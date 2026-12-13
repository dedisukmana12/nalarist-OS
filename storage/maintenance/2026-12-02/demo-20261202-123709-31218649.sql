/*M!999999\- enable the sandbox mode */ 
-- MariaDB dump 10.19  Distrib 10.11.14-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: nos_t_demo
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
-- Current Database: `nos_t_demo`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `nos_t_demo` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `nos_t_demo`;

--
-- Table structure for table `ai_chat_messages`
--

DROP TABLE IF EXISTS `ai_chat_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_chat_messages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `session_id` int(10) unsigned NOT NULL,
  `role` enum('user','assistant') NOT NULL,
  `content` mediumtext NOT NULL,
  `model` varchar(120) DEFAULT NULL,
  `latency_ms` int(10) unsigned DEFAULT NULL,
  `cited_sources` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_aichat_session_id` (`session_id`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_chat_messages`
--

LOCK TABLES `ai_chat_messages` WRITE;
/*!40000 ALTER TABLE `ai_chat_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_chat_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_chat_sessions`
--

DROP TABLE IF EXISTS `ai_chat_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_chat_sessions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'guru',
  `title` varchar(200) NOT NULL DEFAULT 'Percakapan Baru',
  `preset` varchar(60) NOT NULL DEFAULT 'asisten_umum',
  `scope` enum('dinas','kemenag') NOT NULL DEFAULT 'kemenag',
  `model` varchar(120) DEFAULT NULL,
  `is_pinned` tinyint(1) NOT NULL DEFAULT 0,
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_aichat_user_updated` (`user_id`,`updated_at`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_chat_sessions`
--

LOCK TABLES `ai_chat_sessions` WRITE;
/*!40000 ALTER TABLE `ai_chat_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_chat_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_knowledge_chunks`
--

DROP TABLE IF EXISTS `ai_knowledge_chunks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_knowledge_chunks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `doc_id` int(10) unsigned NOT NULL,
  `chunk_index` int(10) unsigned NOT NULL DEFAULT 0,
  `chunk_title` varchar(255) NOT NULL DEFAULT '',
  `keywords` varchar(500) NOT NULL DEFAULT '',
  `content` mediumtext NOT NULL,
  `char_count` int(10) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_aikc_doc_idx` (`doc_id`,`chunk_index`),
  FULLTEXT KEY `ft_aikc_search` (`chunk_title`,`keywords`,`content`)
) ENGINE=InnoDB AUTO_INCREMENT=108 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_knowledge_chunks`
--

LOCK TABLES `ai_knowledge_chunks` WRITE;
/*!40000 ALTER TABLE `ai_knowledge_chunks` DISABLE KEYS */;
INSERT INTO `ai_knowledge_chunks` VALUES
(1,1,0,'Ringkasan Regulasi Permendikdasmen No. 10 Tahun 2025 (SKL)','permendikdasmen 10 2025, 010/2025, skl, standar kompetensi lulusan, 8 dimensi profil lulusan, keimanan, kewargaan, penalaran kritis, kreativitas, kolaborasi, kemandirian, kesehatan, komunikasi  Ringkasan Regulasi Permendikdasmen No. 10 Tahun 2025 (SKL)','## Ringkasan Regulasi Permendikdasmen No. 10 Tahun 2025 (SKL)\nPeraturan Menteri Pendidikan Dasar dan Menengah (Permendikdasmen) Nomor 10 Tahun 2025 menetapkan **Standar Kompetensi Lulusan (SKL)** pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah (menggantikan Permendikbudristek No. 5 Tahun 2022). SKL menjadi acuan utama pengembangan Standar Isi, Standar Proses, Standar Penilaian, dan Capaian Pembelajaran.',427,'2026-11-26 01:02:14'),
(2,1,1,'8 Dimensi Profil Lulusan (Permendikdasmen 10/2025)','permendikdasmen 10 2025, 010/2025, skl, standar kompetensi lulusan, 8 dimensi profil lulusan, keimanan, kewargaan, penalaran kritis, kreativitas, kolaborasi, kemandirian, kesehatan, komunikasi  8 Dimensi Profil Lulusan (Permendikdasmen 10/2025)','## 8 Dimensi Profil Lulusan (Permendikdasmen 10/2025)\nSeluruh proses pendidikan diarahkan membentuk **8 Dimensi Profil Lulusan**:\n1. **Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa** — berakhlak mulia, menjalankan ajaran agama, menghargai keragaman keyakinan.\n2. **Kewargaan** — sadar hak dan kewajiban, cinta tanah air, menjunjung demokrasi, inklusif, dan peduli sosial-global.\n3. **Penalaran Kritis** — berpikir logis, analitis, evaluatif, berbasis bukti untuk memecahkan masalah nyata.\n4. **Kreativitas** — menghasilkan gagasan, karya, atau solusi orisinal dan bermanfaat secara fleksibel.\n5. **Kolaborasi** — mampu bekerja sama secara efektif, berbagi peran, berempati, dan berkontribusi dalam tim.\n6. **Kemandirian** — bertanggung jawab atas proses dan hasil belajar, mampu meregulasi diri dan mengambil keputusan.\n7. **Kesehatan** — menjaga kebugaran fisik, kesehatan mental, pola hidup bersih-sehat, dan keseimbangan hidup.\n8. **Komunikasi** — menyampaikan dan menyimak gagasan secara lisan, tulisan, maupun multimodal secara santun dan efektif.',1058,'2026-11-26 01:02:14'),
(3,1,2,'Implikasi bagi Guru & Perangkat Ajar','permendikdasmen 10 2025, 010/2025, skl, standar kompetensi lulusan, 8 dimensi profil lulusan, keimanan, kewargaan, penalaran kritis, kreativitas, kolaborasi, kemandirian, kesehatan, komunikasi  Implikasi bagi Guru & Perangkat Ajar','## Implikasi bagi Guru & Perangkat Ajar\nSetiap Tujuan Pembelajaran (TP), Modul Ajar, projek kokurikuler, dan asesmen harus memetakan secara eksplisit **Dimensi Profil Lulusan** yang ditumbuhkan (umumnya 2–4 dimensi utama per topik agar fokus dan terukur, bukan mencantumkan seluruh 8 dimensi tanpa aktivitas nyata).',315,'2026-11-26 01:02:14'),
(4,2,0,'Ringkasan Regulasi Permendikdasmen No. 12 Tahun 2025 (Standar Isi)','permendikdasmen 12 2025, 012/2025, standar isi, ruang lingkup materi, bahan kajian, muatan wajib, kurikulum  Ringkasan Regulasi Permendikdasmen No. 12 Tahun 2025 (Standar Isi)','## Ringkasan Regulasi Permendikdasmen No. 12 Tahun 2025 (Standar Isi)\nPermendikdasmen Nomor 12 Tahun 2025 mengatur **Standar Isi** pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah. Standar Isi menetapkan kriteria minimal **ruang lingkup materi (bahan kajian)** yang wajib dipelajari peserta didik untuk mencapai Standar Kompetensi Lulusan (Permendikdasmen 10/2025).',385,'2026-11-26 01:02:14'),
(5,2,1,'Prinsip Perumusan Ruang Lingkup Materi','permendikdasmen 12 2025, 012/2025, standar isi, ruang lingkup materi, bahan kajian, muatan wajib, kurikulum  Prinsip Perumusan Ruang Lingkup Materi','## Prinsip Perumusan Ruang Lingkup Materi\n1. **Muatan Wajib Peraturan Perundang-undangan:** Pendidikan agama, pendidikan Pancasila, bahasa, matematika, IPA, IPS, seni budaya, PJOK, keterampilan/kejuruan, dan muatan lokal.\n2. **Konsep Keilmuan Esensial:** Fokus pada materi esensial dan mendalam (tidak padat hafalan dangkal) agar mendukung *Deep Learning* (Pembelajaran Mendalam).\n3. **Kesesuaian Jalur, Jenjang, dan Fase Perkembangan:** Kedalaman dan keluasan materi disusun progresif dari PAUD hingga SMA/MA/SMK.',514,'2026-11-26 01:02:14'),
(6,2,2,'Panduan Penggunaan bagi Guru','permendikdasmen 12 2025, 012/2025, standar isi, ruang lingkup materi, bahan kajian, muatan wajib, kurikulum  Panduan Penggunaan bagi Guru','## Panduan Penggunaan bagi Guru\nSaat menyusun ATP, Ringkasan Materi, atau Bank Soal, guru wajib memprioritaskan **konsep esensial** dalam ruang lingkup materi sesuai fase, mengaitkannya dengan konteks nyata peserta didik, serta menghindari materi yang keluar dari lingkup fase/jenjang.',285,'2026-11-26 01:02:14'),
(7,3,0,'Ringkasan Regulasi Permendikdasmen No. 13 Tahun 2025','permendikdasmen 13 2025, 013/2025, kurikulum, deep learning, pembelajaran mendalam, koding, kecerdasan artifisial, ai, kokurikuler, intrakurikuler, ekstrakurikuler  Ringkasan Regulasi Permendikdasmen No. 13 Tahun 2025','## Ringkasan Regulasi Permendikdasmen No. 13 Tahun 2025\nPermendikdasmen Nomor 13 Tahun 2025 merupakan **Perubahan atas Permendikbudristek Nomor 12 Tahun 2024 tentang Kurikulum** pada PAUD, Pendidikan Dasar, dan Pendidikan Menengah. Regulasi ini menegaskan keberlanjutan kurikulum nasional tanpa pergantian kurikulum secara radikal, sambil menguatkan kualitas pembelajaran.',372,'2026-11-26 01:02:14'),
(8,3,1,'Poin Perubahan Utama Permendikdasmen 13/2025','permendikdasmen 13 2025, 013/2025, kurikulum, deep learning, pembelajaran mendalam, koding, kecerdasan artifisial, ai, kokurikuler, intrakurikuler, ekstrakurikuler  Poin Perubahan Utama Permendikdasmen 13/2025','## Poin Perubahan Utama Permendikdasmen 13/2025\n1. **Penguatan Pendekatan Pembelajaran Mendalam (*Deep Learning*):** Mengarahkan kegiatan intrakurikuler dan kokurikuler pada pemahaman konsep mendalam, transfer pengetahuan ke situasi nyata, dan refleksi belajar.\n2. **Mata Pelajaran Pilihan Koding dan Kecerdasan Artifisial (KKA / AI):** Diterapkan secara bertahap mulai Tahun Ajaran 2025/2026 (kelas tinggi SD/MI serta jenjang SMP/MTs dan SMA/MA/SMK) sesuai kesiapan satuan pendidikan untuk membekali literasi digital, berpikir komputasional, dan etika AI.\n3. **Fleksibilitas Kokurikuler & Penguatan Karakter:** Kegiatan kokurikuler dirancang fleksibel untuk menumbuhkan **8 Dimensi Profil Lulusan** (tidak kaku pada satu pola projek saja, dapat berbentuk pembelajaran kolaboratif lintas disiplin maupun kegiatan kontekstual sekolah).\n4. **Struktur Kurikulum Satuan Pendidikan (KSP):** Satuan pendidikan menyusun KSP yang kontekstual dengan karakteristik peserta didik, visi-misi, dan sumber daya lokal.',1003,'2026-11-26 01:02:14'),
(9,4,0,'Ringkasan Regulasi Permendikdasmen No. 1 Tahun 2026 (Standar Proses)','permendikdasmen 1 2026, 001/2026, standar proses, perencanaan pembelajaran, pelaksanaan, penilaian proses, berkesadaran, mindful, bermakna, meaningful, menggembirakan, joyful, deep learning, memahami, mengaplikasi, merefleksi  Ringkasan Regulasi Permendikdasmen No. 1 Tahun 2026 (Standar Proses)','## Ringkasan Regulasi Permendikdasmen No. 1 Tahun 2026 (Standar Proses)\nPermendikdasmen Nomor 1 Tahun 2026 (mulai berlaku 5 Januari 2026) mengatur **Standar Proses** pada PAUD, Pendidikan Dasar, dan Pendidikan Menengah, menggantikan Permendikbudristek No. 16 Tahun 2022. Standar Proses mencakup tiga tahapan utuh: **Perencanaan Pembelajaran**, **Pelaksanaan Pembelajaran**, dan **Penilaian Proses Pembelajaran**.',412,'2026-11-26 01:02:14'),
(10,4,1,'3 Prinsip Utama Pembelajaran Mendalam (*Deep Learning*)','permendikdasmen 1 2026, 001/2026, standar proses, perencanaan pembelajaran, pelaksanaan, penilaian proses, berkesadaran, mindful, bermakna, meaningful, menggembirakan, joyful, deep learning, memahami, mengaplikasi, merefleksi  3 Prinsip Utama Pembelajaran Mendalam (*Deep Learning*)','## 3 Prinsip Utama Pembelajaran Mendalam (*Deep Learning*)\nPelaksanaan pembelajaran wajib memenuhi tiga prinsip berikut:\n1. **Berkesadaran (*Mindful*):** Peserta didik memahami tujuan belajarnya, hadir utuh secara mental, aktif mengatur strategi belajar sendiri (*self-regulation*), dan menyadari proses berpikirnya.\n2. **Bermakna (*Meaningful*):** Materi terhubung dengan pengalaman, konteks kehidupan nyata, lintas disiplin ilmu, dan manfaat aplikatif sehingga membangun pemahaman konseptual jangka panjang (bukan hafalan sesaat).\n3. **Menggembirakan (*Joyful*):** Suasana belajar aman secara psikologis, positif, inklusif, menantang sesuai kemampuan, dan menumbuhkan rasa ingin tahu serta motivasi intrinsik.',711,'2026-11-26 01:02:14'),
(11,4,2,'Pengalaman Belajar & Komponen Minimal Perencanaan (RPP / Modul Ajar)','permendikdasmen 1 2026, 001/2026, standar proses, perencanaan pembelajaran, pelaksanaan, penilaian proses, berkesadaran, mindful, bermakna, meaningful, menggembirakan, joyful, deep learning, memahami, mengaplikasi, merefleksi  Pengalaman Belajar & Komponen Minimal Perencanaan (RPP / Modul Ajar)','## Pengalaman Belajar & Komponen Minimal Perencanaan (RPP / Modul Ajar)\n- **Komponen minimal Perencanaan Pembelajaran:** (1) Tujuan Pembelajaran, (2) Langkah-langkah / Skenario Pembelajaran, dan (3) Asesmen Pembelajaran.\n- **Alur Pengalaman Belajar *Deep Learning*:**\n  - **Memahami:** membangun konsep esensial, mengaitkan pengetahuan awal, eksplorasi inkuiri.\n  - **Mengaplikasi:** menerapkan konsep pada masalah kontekstual/proyek/studi kasus nyata.\n  - **Merefleksi:** mengevaluasi proses dan hasil belajar, menyimpulkan makna, serta merencanakan tindak lanjut perbaikan diri.\n- **Penilaian Proses:** Dilaksanakan berkelanjutan (asesmen awal/diagnostik, formatif sebagai umpan balik selama proses, dan sumatif untuk mengukur ketercapaian TP secara holistik).',762,'2026-11-26 01:02:14'),
(12,5,0,'Ringkasan SK Kepala BSKAP No. 046/H/KR/2025 (Capaian Pembelajaran)','bskap 046 2025, 046/H/KR/2025, capaian pembelajaran, cp, fase fondasi, fase a, fase b, fase c, fase d, fase e, fase f, atp, tujuan pembelajaran  Ringkasan SK Kepala BSKAP No. 046/H/KR/2025 (Capaian Pembelajaran)','## Ringkasan SK Kepala BSKAP No. 046/H/KR/2025 (Capaian Pembelajaran)\nKeputusan Kepala BSKAP Kemendikdasmen Nomor **046/H/KR/2025** (ditetapkan 16 Juli 2025) menetapkan **Capaian Pembelajaran (CP)** pada PAUD, Pendidikan Dasar, dan Pendidikan Menengah serta mencabut SK BSKAP No. 32/H/KR/2024. CP adalah kompetensi pembelajaran yang harus dicapai peserta didik pada setiap fase perkembangan.',391,'2026-11-26 01:02:14'),
(13,5,1,'Pemetaan Fase Pembelajaran','bskap 046 2025, 046/H/KR/2025, capaian pembelajaran, cp, fase fondasi, fase a, fase b, fase c, fase d, fase e, fase f, atp, tujuan pembelajaran  Pemetaan Fase Pembelajaran','## Pemetaan Fase Pembelajaran\n- **Fase Fondasi:** PAUD (TK/RA/KB) — fokus pada 6 kemampuan fondasi & transisi mulus ke SD/MI.\n- **Fase A:** Kelas I–II SD/MI\n- **Fase B:** Kelas III–IV SD/MI\n- **Fase C:** Kelas V–VI SD/MI\n- **Fase D:** Kelas VII–IX SMP/MTs\n- **Fase E:** Kelas X SMA/MA/SMK\n- **Fase F:** Kelas XI–XII SMA/MA/SMK',326,'2026-11-26 01:02:14'),
(14,5,2,'Tata Cara Menurunkan CP (BSKAP 046/2025) ke TP dan ATP','bskap 046 2025, 046/H/KR/2025, capaian pembelajaran, cp, fase fondasi, fase a, fase b, fase c, fase d, fase e, fase f, atp, tujuan pembelajaran  Tata Cara Menurunkan CP (BSKAP 046/2025) ke TP dan ATP','## Tata Cara Menurunkan CP (BSKAP 046/2025) ke TP dan ATP\n1. **Analisis Elemen CP:** Identifikasi kompetensi (kata kerja operasional) dan konten/lingkup materi esensial di setiap elemen mapel pada fase terkait.\n2. **Rumuskan Tujuan Pembelajaran (TP):** Gabungkan Kompetensi + Lingkup Materi (+ Variasi/Konteks bila perlu) dalam kalimat yang operasional dan dapat diukur.\n3. **Susun Alur Tujuan Pembelajaran (ATP):** Urutkan TP secara logis dari konkret ke abstrak, sederhana ke kompleks, dan lintas semester dalam satu fase, lengkap dengan alokasi JP dan pemetaan Dimensi Profil Lulusan.\n4. **Catatan Akurasi:** Bila redaksi verbatim CP mapel spesifik belum diunggah ke Perpustakaan KBA, susun turunan TP/ATP selaras struktur elemen BSKAP 046/2025 dan ingatkan guru untuk memverifikasi bunyi redaksi CP pada lampiran resmi mapel terkait.',837,'2026-11-26 01:02:14'),
(15,6,0,'Ringkasan SK Kepala BSKAP No. 058/H/KR/2025 (Alur Perkembangan Kompetensi)','bskap 058 2025, 058/H/KR/2025, alur perkembangan kompetensi, 8 dimensi profil lulusan, subdimensi, berkembang, cakap, mahir, kokurikuler  Ringkasan SK Kepala BSKAP No. 058/H/KR/2025 (Alur Perkembangan Kompetensi)','## Ringkasan SK Kepala BSKAP No. 058/H/KR/2025 (Alur Perkembangan Kompetensi)\nKeputusan Kepala BSKAP Nomor **058/H/KR/2025** menetapkan **Alur Perkembangan Kompetensi** dari PAUD hingga Pendidikan Menengah sebagai panduan operasional untuk memetakan, menumbuhkan, dan menilai ketercapaian **8 Dimensi Profil Lulusan** (Permendikdasmen 10/2025) dalam kerangka Pembelajaran Mendalam (*Deep Learning*).',399,'2026-11-26 01:02:14'),
(16,6,1,'Struktur Tahapan Perkembangan Kompetensi','bskap 058 2025, 058/H/KR/2025, alur perkembangan kompetensi, 8 dimensi profil lulusan, subdimensi, berkembang, cakap, mahir, kokurikuler  Struktur Tahapan Perkembangan Kompetensi','## Struktur Tahapan Perkembangan Kompetensi\nSetiap dimensi profil lulusan diuraikan ke dalam **subdimensi** dan **tahapan progresi kompetensi** secara bertingkat sesuai jenjang/fase:\n- **Tahap Awal / Berkembang:** Peserta didik mulai mengenal dan mempraktikkan kompetensi dengan bimbingan/scaffolding terstruktur dari guru.\n- **Tahap Cakap:** Peserta didik mampu menerapkan kompetensi secara mandiri pada berbagai konteks pembelajaran sehari-hari.\n- **Tahap Mahir:** Peserta didik mampu mentransfer, mengevaluasi, mengkreasi solusi baru, serta menjadi teladan/penggerak bagi lingkungan sekitarnya.',597,'2026-11-26 01:02:14'),
(17,6,2,'Penerapan dalam Asesmen & Rubrik','bskap 058 2025, 058/H/KR/2025, alur perkembangan kompetensi, 8 dimensi profil lulusan, subdimensi, berkembang, cakap, mahir, kokurikuler  Penerapan dalam Asesmen & Rubrik','## Penerapan dalam Asesmen & Rubrik\nGuru menggunakan Alur Perkembangan Kompetensi BSKAP 058/2025 untuk merancang **rubrik observasi kokurikuler**, indikator karakter pada Modul Ajar, serta deskripsi capaian kualitatif yang menggambarkan kemajuan nyata peserta didik (bukan sekadar angka kognitif).',297,'2026-11-26 01:02:14'),
(18,7,0,'Ringkasan KMA No. 1503 Tahun 2025 (Kurikulum Madrasah & KBC)','kma 1503 2025, kma 450 2024, kemenag, madrasah, kurikulum berbasis cinta, kbc, panca cinta, deep learning, ra, mi, mts, ma, mak, moderasi beragama, growth mindset  Ringkasan KMA No. 1503 Tahun 2025 (Kurikulum Madrasah & KBC)','## Ringkasan KMA No. 1503 Tahun 2025 (Kurikulum Madrasah & KBC)\nKeputusan Menteri Agama (KMA) Nomor **1503 Tahun 2025** merupakan pembaruan atas KMA Nomor 450 Tahun 2024 tentang *Pedoman Implementasi Kurikulum pada RA, MI, MTs, MA, dan MAK*. KMA 1503/2025 mensinergikan transformasi pendidikan madrasah melalui dua pilar terpadu:\n1. **Pembelajaran Mendalam (*Deep Learning*):** Berkesadaran (*mindful*), bermakna (*meaningful*), dan menggembirakan (*joyful*).\n2. **Kurikulum Berbasis Cinta (KBC):** Penguatan dimensi afektif, karakter spiritual, nilai kemanusiaan, moderasi beragama, dan kepedulian ekologis di madrasah.',620,'2026-11-26 01:02:14'),
(19,7,1,'Landasan Panca Cinta dalam KBC (KMA 1503/2025)','kma 1503 2025, kma 450 2024, kemenag, madrasah, kurikulum berbasis cinta, kbc, panca cinta, deep learning, ra, mi, mts, ma, mak, moderasi beragama, growth mindset  Landasan Panca Cinta dalam KBC (KMA 1503/2025)','## Landasan Panca Cinta dalam KBC (KMA 1503/2025)\nKurikulum Berbasis Cinta bukan mata pelajaran berdiri sendiri, melainkan **ruh/jiwa pedagogis** yang diintegrasikan ke intrakurikuler, kokurikuler, ekstrakurikuler, dan budaya madrasah melalui **Panca Cinta**:\n1. **Cinta Allah SWT dan Rasulullah SAW** (*Sumber Cinta*): menumbuhkan ketauhidan, keikhlasan, ibadah yang penuh kesadaran, dan keteladanan akhlak Nabi.\n2. **Cinta Diri Sendiri dan Sesama Manusia** (*Tali Cinta*): menghargai martabat diri, berbakti kepada orang tua & guru, empati, anti-perundungan, moderat, dan toleran dalam keberagaman.\n3. **Cinta Ilmu** (*Tanda Cinta*): semangat belajar sepanjang hayat, rasa ingin tahu, berpikir kritis-ilmiah, jujur akademik, dan berkarya manfaat.\n4. **Cinta Lingkungan** (*Ekoteologi / Tanda Cinta*): kesadaran menjaga kelestarian alam, kebersihan madrasah, hemat energi/air, dan tanggung jawab sebagai khalifah di bumi.\n5. **Cinta Tanah Air** (*Hubbul Wathan*): nasionalisme, menjaga keutuhan NKRI, menghargai budaya bangsa, dan berkontribusi positif bagi masyarakat.',1070,'2026-11-26 01:02:14'),
(20,7,2,'Paradigma Pendidik Madrasah (*Growth Mindset*)','kma 1503 2025, kma 450 2024, kemenag, madrasah, kurikulum berbasis cinta, kbc, panca cinta, deep learning, ra, mi, mts, ma, mak, moderasi beragama, growth mindset  Paradigma Pendidik Madrasah (*Growth Mindset*)','## Paradigma Pendidik Madrasah (*Growth Mindset*)\nImplementasi KMA 1503/2025 menekankan pergeseran pola pikir guru ke ***growth mindset*** dan pendekatan humanis **\"mengajar dengan cinta, bukan menghajar\"** — membangun iklim belajar yang penuh kasih sayang, aman, menghargai keunikan tiap murid, namun tetap menjaga standar mutu akademik yang tinggi.',350,'2026-11-26 01:02:14'),
(21,8,0,'Ringkasan Kepdirjen Pendis No. 6077 Tahun 2025 (Panduan KBC)','6077 2025, kma 6077, kepdirjen pendis 6077, panduan kbc, kurikulum berbasis cinta, compassionate teaching, discovery dream design, integrasi sains spiritual, rahmatan lil alamin, budaya madrasah  Ringkasan Kepdirjen Pendis No. 6077 Tahun 2025 (Panduan KBC)','## Ringkasan Kepdirjen Pendis No. 6077 Tahun 2025 (Panduan KBC)\nKeputusan Direktur Jenderal Pendidikan Islam Nomor **6077 Tahun 2025** menetapkan **Panduan Kurikulum Berbasis Cinta (KBC)** bagi seluruh madrasah (MI, MTs, MA/MAK) dan lembaga pendidikan Islam untuk menerjemahkan nilai kasih sayang, empati, harmoni, dan tanggung jawab ekologis ke dalam praktik pembelajaran nyata.',379,'2026-11-26 01:02:14'),
(22,8,1,'Prinsip Pedagogi Cinta (*Compassionate Teaching*)','6077 2025, kma 6077, kepdirjen pendis 6077, panduan kbc, kurikulum berbasis cinta, compassionate teaching, discovery dream design, integrasi sains spiritual, rahmatan lil alamin, budaya madrasah  Prinsip Pedagogi Cinta (*Compassionate Teaching*)','## Prinsip Pedagogi Cinta (*Compassionate Teaching*)\n1. **Memanusiakan Peserta Didik:** Memandang murid sebagai manusia seutuhnya (potensi intelektual, emosi, latar belakang sosial, kebutuhan psikologis, dan kesulitan belajar) tanpa mengorbankan ketegasan dan kualitas akademik.\n2. **Integrasi Sains dan Spiritual (*Rahmatan lil \'Alamin*):** Ilmu pengetahuan (Matematika, IPA, IPS, Bahasa, Informatika, maupun PAI) tidak diajarkan sebagai hafalan kaku semata, tetapi sebagai jalan mengenal kebesaran Allah SWT (*ayat kauniyah & qauliyah*) serta menghadirkan kebermanfaatan bagi sesama dan alam semesta.\n3. **Kerangka Pengalaman *Discovery – Dream – Design*:**\n   - **Discovery (Menemukan):** Menggali pengalaman positif, potensi diri, serta fenomena nyata/masalah kehidupan yang relevan.\n   - **Dream (Membayangkan):** Membangun visi kebaikan, solusi kreatif, dan cita-cita kebermanfaatan bagi diri, sesama, lingkungan, dan bangsa.\n   - **Design (Merancang & Mewujudkan):** Merancang aksi nyata, proyek kolaboratif, atau pembiasaan konkret yang dapat dipraktikkan di kelas maupun madrasah.',1089,'2026-11-26 01:02:14'),
(23,8,2,'Integrasi KBC ke Dalam Perangkat Ajar & Budaya Madrasah','6077 2025, kma 6077, kepdirjen pendis 6077, panduan kbc, kurikulum berbasis cinta, compassionate teaching, discovery dream design, integrasi sains spiritual, rahmatan lil alamin, budaya madrasah  Integrasi KBC ke Dalam Perangkat Ajar & Budaya Madrasah','## Integrasi KBC ke Dalam Perangkat Ajar & Budaya Madrasah\n- **Intrakurikuler:** Sisipkan minimal 1–2 tema **Panca Cinta** secara alami ke dalam pertanyaan pemantik, studi kasus/konteks soal, aktivitas kolaborasi, dan refleksi penutup (jangan ditempel artifisial).\n- **Kokurikuler & Ekstrakurikuler:** Projek tematik lintas mapel berbasis aksi nyata (ekoteologi/madrasah hijau, toleransi & anti-bullying, literasi digital beretika, bakti sosial).\n- **Iklim & Budaya Madrasah:** Komunikasi guru yang empatik, disiplin positif, pembiasaan salam/doa/literasi, dan ruang kelas yang aman serta inklusif.',598,'2026-11-26 01:02:14'),
(24,9,0,'Taksonomi Bloom Revisi (C1–C6) & Kata Kerja Operasional (KKO)','taksonomi bloom, c1, c2, c3, c4, c5, c6, kko, kata kerja operasional, solo, hots, akm, kisi-kisi, kartu soal, pilihan ganda, kompleks, menjodohkan, isian, uraian  Taksonomi Bloom Revisi (C1–C6) & Kata Kerja Operasional (KKO)','## Taksonomi Bloom Revisi (C1–C6) & Kata Kerja Operasional (KKO)\n- **C1 Mengingat (LOTS):** menyebutkan, mengidentifikasi, mendefinisikan, mendaftar.\n- **C2 Memahami (LOTS):** menjelaskan, merangkum, mengklasifikasikan, membandingkan, menafsirkan.\n- **C3 Menerapkan (MOTS):** menghitung, menggunakan, mendemonstrasikan, memecahkan masalah rutin.\n- **C4 Menganalisis (HOTS):** menelaah, menguraikan hubungan sebab-akibat, membedakan fakta & opini, mendiagnosis pola/data.\n- **C5 Mengevaluasi (HOTS):** menilai, mengkritisi, memvalidasi argumen, memutuskan pilihan terbaik berdasarkan kriteria.\n- **C6 Mencipta (HOTS):** merancang, menyusun strategi/solusi baru, memodifikasi, merumuskan hipotesis/karya orisinal.',711,'2026-11-26 01:02:14'),
(25,9,1,'Taksonomi SOLO (Pendukung Pembelajaran Mendalam)','taksonomi bloom, c1, c2, c3, c4, c5, c6, kko, kata kerja operasional, solo, hots, akm, kisi-kisi, kartu soal, pilihan ganda, kompleks, menjodohkan, isian, uraian  Taksonomi SOLO (Pendukung Pembelajaran Mendalam)','## Taksonomi SOLO (Pendukung Pembelajaran Mendalam)\nDigunakan untuk mengukur kedalaman pemahaman (selaras *Deep Learning*):\n1. **Prastruktural:** Belum memahami konsep.\n2. **Unistruktural:** Memahami 1 aspek terpisah.\n3. **Multistruktural:** Memahami beberapa aspek tetapi belum menghubungkannya.\n4. **Relasional:** Mampu menghubungkan berbagai konsep menjadi satu kesatuan bermakna (target minimal *Deep Learning*).\n5. **Abstrak Diperluas (*Extended Abstract*):** Mampu mentransfer dan menggeneralisasi konsep ke situasi baru lintas konteks.',542,'2026-11-26 01:02:14'),
(26,9,2,'Kaidah Penulisan Soal HOTS / AKM (5 Format NOS CBT)','taksonomi bloom, c1, c2, c3, c4, c5, c6, kko, kata kerja operasional, solo, hots, akm, kisi-kisi, kartu soal, pilihan ganda, kompleks, menjodohkan, isian, uraian  Kaidah Penulisan Soal HOTS / AKM (5 Format NOS CBT)','## Kaidah Penulisan Soal HOTS / AKM (5 Format NOS CBT)\n1. Wajib berbasis **stimulus kontekstual** (teks informasi, grafik, tabel data, studi kasus nyata, atau fenomena sosial/sains).\n2. Mengukur transfer konsep (C4–C6), bukan sekadar mengingat hafalan.\n3. Pengecoh (*distractor*) pada PG Tunggal & PG Kompleks harus homogen, logis, panjang relatif seimbang, dan tanpa petunjuk jawaban terselubung.\n4. Mendukung 5 bentuk soal NOS CBT: **Pilihan Ganda Tunggal**, **Pilihan Ganda Kompleks** (multi-jawaban benar / Benar-Salah), **Menjodohkan**, **Isian Singkat**, dan **Uraian/Esai** beserta pedoman penskoran.',607,'2026-11-26 01:02:14'),
(27,10,0,'Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)','kktp, kriteria ketercapaian tujuan pembelajaran, rubrik, asesmen formatif, asesmen sumatif, diferensiasi, konten, proses, produk, remedial, pengayaan  Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)','## Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)\nKKTP menggantikan pendekatan KKM angka tunggal kaku dengan kriteria deskriptif yang transparan. Pendidik dapat memilih 3 pendekatan:\n1. **Deskripsi Kriteria:** Daftar indikator memadai / tidak memadai.\n2. **Rubrik (Sangat Dianjurkan):** Skala 4 tingkat (*Perlu Bimbingan*, *Cukup*, *Baik*, *Sangat Baik*) dengan deskriptor perilaku terukur.\n3. **Interval Nilai:** Misal 0–40% (belum mencapai, remedial seluruh bagian), 41–65% (belum mencapai, remedial bagian tertentu), 66–85% (mencapai ketuntasan), 86–100% (mencapai, perlu pengayaan/tantangan).',598,'2026-11-26 01:02:14'),
(28,10,1,'Pembelajaran Berdiferensiasi','kktp, kriteria ketercapaian tujuan pembelajaran, rubrik, asesmen formatif, asesmen sumatif, diferensiasi, konten, proses, produk, remedial, pengayaan  Pembelajaran Berdiferensiasi','## Pembelajaran Berdiferensiasi\nMemenuhi keragaman kesiapan belajar, minat, dan profil belajar peserta didik melalui:\n- **Diferensiasi Konten:** Variasi tingkat kompleksitas bacaan/sumber belajar (infografis, video, teks bertingkat).\n- **Diferensiasi Proses:** Variasi strategi & pendampingan (*scaffolding* intensif untuk yang perlu bimbingan, eksplorasi mandiri/tutor sebaya untuk yang mahir).\n- **Diferensiasi Produk:** Pilihan bentuk unjuk kerja (esai, poster, presentasi, video singkat, model/simulasi) dengan tetap mengacu pada rubrik TP yang sama.',554,'2026-11-26 01:02:14'),
(29,10,2,'Tindak Lanjut Remedial & Pengayaan','kktp, kriteria ketercapaian tujuan pembelajaran, rubrik, asesmen formatif, asesmen sumatif, diferensiasi, konten, proses, produk, remedial, pengayaan  Tindak Lanjut Remedial & Pengayaan','## Tindak Lanjut Remedial & Pengayaan\n- **Remedial:** Bukan sekadar mengulang soal yang sama, melainkan pembelajaran ulang terfokus pada konsep miskonsepsi, bimbingan individual/kelompok kecil, atau tutor sebaya.\n- **Pengayaan:** Tugas eksplorasi mendalam, studi kasus tingkat lanjut (SOLO *Extended Abstract*), atau proyek mini terapan.',337,'2026-11-26 01:02:14'),
(30,11,0,'1. Landasan Hukum Kanonis Madrasah','kurma,kom,madrasah,kma 450 2024,kma 1503 2025,kbc,panca cinta,8 dpl,dirjen pendis 6077,dirjen pendis 9941,dirjen pendis 4860,bskap 046 2025,struktur kurikulum  1. Landasan Hukum Kanonis Madrasah','## 1. Landasan Hukum Kanonis Madrasah\n- **KMA Nomor 450 Tahun 2024** tentang Pedoman Implementasi Kurikulum pada RA, MI, MTs, MA, dan MAK.\n- **KMA Nomor 1503 Tahun 2025** tentang Perubahan atas KMA 450 Tahun 2024 yang memperkuat pendekatan **Pembelajaran Mendalam (*Deep Learning*)** dan **Kurikulum Berbasis Cinta (KBC)**.\n- **Kepdirjen Pendis Nomor 6077 Tahun 2025** tentang Panduan Kurikulum Berbasis Cinta (KBC) di Madrasah.\n- **Kepdirjen Pendis Nomor 9941 Tahun 2025** tentang Capaian Pembelajaran (CP) PAI dan Bahasa Arab pada Madrasah (pembaruan dari 3302/2024).\n- **Kepdirjen Pendis Nomor 4860 Tahun 2026** tentang Pedoman Kalender Pendidikan Madrasah Tahun Ajaran 2026/2027.\n- **Kepka BSKAP Nomor 046/H/KR/2025** tentang Capaian Pembelajaran (CP) Mata Pelajaran Umum PAUD, Dikdas, dan Dikmen.\n- **Permendikdasmen Nomor 9, 10, 11, 12, 13 Tahun 2025** (TKA, SKL 8 Dimensi Profil Lulusan, Beban Kerja Guru, Standar Isi, Perubahan Kurikulum) dan **Permendikdasmen Nomor 1 Tahun 2026** (Standar Proses Pembelajaran Mendalam).',1029,'2026-11-26 11:25:09'),
(31,11,1,'2. Kerangka Karakter & Kokurikuler Madrasah (8 DPL + KBC / Panca Cinta)','kurma,kom,madrasah,kma 450 2024,kma 1503 2025,kbc,panca cinta,8 dpl,dirjen pendis 6077,dirjen pendis 9941,dirjen pendis 4860,bskap 046 2025,struktur kurikulum  2. Kerangka Karakter & Kokurikuler Madrasah (8 DPL + KBC / Panca Cinta)','## 2. Kerangka Karakter & Kokurikuler Madrasah (8 DPL + KBC / Panca Cinta)\nPenguatan karakter dan kegiatan kokurikuler pada Madrasah mengintegrasikan secara utuh:\n1. **8 Dimensi Profil Lulusan (8 DPL)**: (1) Keimanan dan Ketakwaan kepada Tuhan YME, (2) Kewargaan, (3) Penalaran Kritis, (4) Kreativitas, (5) Kolaborasi, (6) Kemandirian, (7) Kesehatan, dan (8) Komunikasi.\n2. **Kurikulum Berbasis Cinta (KBC) — Panca Cinta**:\n   - **Cinta Allah SWT dan Rasul-Nya** (tauhid, ibadah sadar, akhlak karimah).\n   - **Cinta Ilmu** (rasa ingin tahu mendalam, literasi, riset, moderasi beragama).\n   - **Cinta Lingkungan** (ekoteologi, kepedulian alam, madrasah bersih & lestari).\n   - **Cinta Diri dan Sesama** (empati, anti-perundungan, ukhuwah islamiyah/basyariyah/wathaniyah).\n   - **Cinta Tanah Air** (nasionalisme religius, merawat kebinekaan NKRI).',845,'2026-11-26 11:25:09'),
(32,11,2,'3. Prinsip Penyusunan Dokumen KURMA','kurma,kom,madrasah,kma 450 2024,kma 1503 2025,kbc,panca cinta,8 dpl,dirjen pendis 6077,dirjen pendis 9941,dirjen pendis 4860,bskap 046 2025,struktur kurikulum  3. Prinsip Penyusunan Dokumen KURMA','## 3. Prinsip Penyusunan Dokumen KURMA\n1. **Berpusat pada Peserta Didik**: menjawab keragaman tahap perkembangan, potensi, dan kebutuhan belajar murid madrasah.\n2. **Kontekstual**: mencerminkan kekhasan sosial-budaya, geografis, ekosistem pesantren/masyarakat sekitar, dan aset nyata madrasah.\n3. **Esensial**: memuat informasi pokok yang operasional dan langsung menjadi rujukan guru — hindari salin-tempel teori umum.\n4. **Akuntabel**: berbasis data aktual peserta didik, PTK, sarpras, serta hasil rapat evaluasi tahun ajaran sebelumnya.\n5. **Melibatkan Pemangku Kepentingan**: disusun bersama Komite Madrasah, orang tua, tokoh masyarakat, dan disupervisi Pengawas Madrasah.',676,'2026-11-26 11:25:09'),
(33,11,3,'4. Struktur Bab Kanonis KURMA','kurma,kom,madrasah,kma 450 2024,kma 1503 2025,kbc,panca cinta,8 dpl,dirjen pendis 6077,dirjen pendis 9941,dirjen pendis 4860,bskap 046 2025,struktur kurikulum  4. Struktur Bab Kanonis KURMA','## 4. Struktur Bab Kanonis KURMA\n- **Halaman Awal**: Cover berlogo madrasah, Lembar Pengesahan (Kepala Madrasah, Komite Madrasah, Kepala Kantor Kemenag Kab./Kota u.b. Kasi Penmad), Kata Pengantar, Daftar Isi.\n- **BAB I — Karakteristik Madrasah**: (1.1) Profil peserta didik & PTK berbasis data riil; (1.2) Konteks sosial-budaya, geografis, dan kemitraan; (1.3) Analisis SWOT, kekhasan madrasah, dan fokus perbaikan tahun berjalan.\n- **BAB II — Visi, Misi, dan Tujuan Madrasah**: (2.1) Visi; (2.2) Misi; (2.3) Tujuan jangka pendek & menengah yang terhubung langsung dengan 8 DPL + Panca Cinta KBC.\n- **BAB III — Pengorganisasian Pembelajaran**: (3.1) Intrakurikuler (rumpun PAI: Al-Qur\'an Hadis, Akidah Akhlak, Fikih, SKI + Bahasa Arab + mapel umum + pilihan Koding & AI + Mulok keagamaan/daerah); (3.2) Kokurikuler (8 DPL + KBC); (3.3) Ekstrakurikuler & pembiasaan harian.\n- **BAB IV — Perencanaan Pembelajaran**: (4.1) Ruang lingkup madrasah (CP PAI/B.Arab Pendis 9941/2025 + CP Umum BSKAP 046/H/KR/2025 → TP → ATP berbasis *Deep Learning* Mindful-Meaningful-Joyful); (4.2) Ruang lingkup kelas, asesmen diagnostik/formatif/sumatif, KKTP, kesiapan TKA (Permendikdasmen 9/2025); (4.3) Kriteria kenaikan kelas, kelulusan, dan mutasi.\n- **BAB V — Pendampingan, Evaluasi, dan Pengembangan Profesional**: supervisi akademik kepala/pengawas, KKG/MGMP madrasah, refleksi kurikulum jangka pendek (semester) & jangka panjang (4–5 tahun).\n- **Lampiran**: Kalender Pendidikan, SK Tim Pengembang Kurikulum, Berita Acara Rapat Evaluasi Kurikulum.',1533,'2026-11-26 11:25:09'),
(34,12,0,'1. Landasan Hukum Kanonis Sekolah Umum (Dinas Pendidikan)','ksp,kosp,dinas,permendikbudristek 12 2024,permendikdasmen 13 2025,permendikdasmen 10 2025,permendikdasmen 1 2026,bskap,8 dpl,deep learning,koding ai  1. Landasan Hukum Kanonis Sekolah Umum (Dinas Pendidikan)','## 1. Landasan Hukum Kanonis Sekolah Umum (Dinas Pendidikan)\n- **Permendikbudristek Nomor 12 Tahun 2024** tentang Kurikulum pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah (mengganti istilah KOSP menjadi KSP).\n- **Permendikdasmen Nomor 10 Tahun 2025** tentang Standar Kompetensi Lulusan (SKL — menetapkan **8 Dimensi Profil Lulusan**).\n- **Permendikdasmen Nomor 12 Tahun 2025** tentang Standar Isi.\n- **Permendikdasmen Nomor 13 Tahun 2025** tentang Perubahan atas Permendikbudristek 12/2024 (penguatan *Deep Learning*, penyesuaian kokurikuler, dan mata pelajaran pilihan **Koding dan Kecerdasan Artifisial / AI**).\n- **Permendikdasmen Nomor 1 Tahun 2026** tentang Standar Proses Pembelajaran Mendalam.\n- **SK Kepala BSKAP No. 046/H/KR/2025** (Capaian Pembelajaran) & **No. 058/H/KR/2025** (Alur Perkembangan Kompetensi) serta **Panduan Pengembangan KSP Edisi Revisi 2025**.',894,'2026-11-26 11:25:09'),
(35,12,1,'2. 8 Dimensi Profil Lulusan & Pembelajaran Mendalam (*Deep Learning*)','ksp,kosp,dinas,permendikbudristek 12 2024,permendikdasmen 13 2025,permendikdasmen 10 2025,permendikdasmen 1 2026,bskap,8 dpl,deep learning,koding ai  2. 8 Dimensi Profil Lulusan & Pembelajaran Mendalam (*Deep Learning*)','## 2. 8 Dimensi Profil Lulusan & Pembelajaran Mendalam (*Deep Learning*)\n1. **8 Dimensi Profil Lulusan (8 DPL)**: Keimanan dan Ketakwaan kepada Tuhan YME, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, dan Komunikasi.\n2. **Tiga Pilar Pembelajaran Mendalam**:\n   - **Berkesadaran (*Mindful*)**: murid memahami tujuan belajar dan merefleksikan proses berpikirnya.\n   - **Bermakna (*Meaningful*)**: konsep terhubung dengan kehidupan nyata dan konteks lokal.\n   - **Menggembirakan (*Joyful*)**: lingkungan belajar aman, menghargai suara murid, memicu rasa ingin tahu melalui olah pikir, olah hati, olah rasa, dan olah raga.',650,'2026-11-26 11:25:09'),
(36,12,2,'3. Komponen Minimal Wajib KSP (Pasal 29 Permendikbudristek 12/2024 & Panduan BSKAP 2025)','ksp,kosp,dinas,permendikbudristek 12 2024,permendikdasmen 13 2025,permendikdasmen 10 2025,permendikdasmen 1 2026,bskap,8 dpl,deep learning,koding ai  3. Komponen Minimal Wajib KSP (Pasal 29 Permendikbudristek 12/2024 & Panduan BSKAP 2025)','## 3. Komponen Minimal Wajib KSP (Pasal 29 Permendikbudristek 12/2024 & Panduan BSKAP 2025)\n- **Halaman Awal**: Sampul, Lembar Pengesahan (Kepala Sekolah, Ketua Komite Sekolah, Kepala Dinas Pendidikan / Cabang Dinas / Pengawas Pembina), Kata Pengantar, Daftar Isi.\n- **BAB I — Karakteristik Satuan Pendidikan**: analisis data riil peserta didik, PTK, sarpras, konteks sosial-budaya-ekonomi, kemitraan (dan DUDI khusus SMK), serta analisis SWOT/Rapor Pendidikan.\n- **BAB II — Visi, Misi, dan Tujuan Satuan Pendidikan**: selaras dengan 8 Dimensi Profil Lulusan dan kekhasan daerah.\n- **BAB III — Pengorganisasian Pembelajaran**:\n  - **Intrakurikuler**: struktur mapel & alokasi JP per tahun/minggu (termasuk mapel pilihan Koding & AI serta Muatan Lokal).\n  - **Kokurikuler**: penguatan, pendalaman, dan pengayaan intrakurikuler lintas disiplin untuk mencapai 8 Dimensi Profil Lulusan.\n  - **Ekstrakurikuler**: pengembangan minat, bakat, dan pembiasaan positif.\n- **BAB IV — Perencanaan Pembelajaran**: ruang lingkup satuan pendidikan (CP → TP → ATP), ruang lingkup kelas (Modul Ajar/RPP *Deep Learning*, asesmen, KKTP), serta kriteria kenaikan kelas, kelulusan, dan mutasi.\n- **BAB V — Pendampingan, Evaluasi, dan Pengembangan Profesional**: supervisi akademik, komunitas belajar (Kombel), evaluasi kurikulum jangka pendek & panjang.\n- **Lampiran**: Kalender Pendidikan, SK Tim Pengembang Kurikulum, Berita Acara Rapat Evaluasi Kurikulum.',1436,'2026-11-26 11:25:09'),
(37,13,0,'B99B54F1 KBA','batch9 B99B54F1 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 06:13 WIB\n\nRegulasi Uji\n\nB99B54F1_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 06:13:55'),
(38,14,0,'B90D233A KBA','batch9 B90D233A KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 06:14 WIB\n\nRegulasi Uji\n\nB90D233A_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 06:14:32'),
(39,15,0,'B9AF4437 KBA','batch9 B9AF4437 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 06:16 WIB\n\nRegulasi Uji\n\nB9AF4437_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 06:16:27'),
(40,16,0,'B91C25AB KBA','batch9 B91C25AB KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 06:37 WIB\n\nRegulasi Uji\n\nB91C25AB_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 06:37:02'),
(41,17,0,'B91C25AB Dinas','B91C25AB Dinas','## B91C25AB Dinas\nB91C25AB_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 06:37:02'),
(42,18,0,'B90E2AFE KBA','batch9 B90E2AFE KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 06:37 WIB\n\nRegulasi Uji\n\nB90E2AFE_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 06:37:19'),
(43,19,0,'B90E2AFE Dinas','B90E2AFE Dinas','## B90E2AFE Dinas\nB90E2AFE_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 06:37:19'),
(44,20,0,'B95376BF KBA','batch9 B95376BF KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 06:37 WIB\n\nRegulasi Uji\n\nB95376BF_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 06:37:51'),
(45,21,0,'B95376BF Dinas','B95376BF Dinas','## B95376BF Dinas\nB95376BF_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 06:37:51'),
(46,22,0,'B9C26822 KBA','batch9 B9C26822 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 06:39 WIB\n\nRegulasi Uji\n\nB9C26822_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 06:39:01'),
(47,23,0,'B9C26822 Dinas','B9C26822 Dinas','## B9C26822 Dinas\nB9C26822_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 06:39:01'),
(48,24,0,'B925C7C3 KBA','batch9 B925C7C3 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 06:39 WIB\n\nRegulasi Uji\n\nB925C7C3_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 06:39:26'),
(49,25,0,'B925C7C3 Dinas','B925C7C3 Dinas','## B925C7C3 Dinas\nB925C7C3_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 06:39:26'),
(50,26,0,'B93B2575 KBA','batch9 B93B2575 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 07:40 WIB\n\nRegulasi Uji\n\nB93B2575_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 07:40:42'),
(51,27,0,'B93B2575 Dinas','B93B2575 Dinas','## B93B2575 Dinas\nB93B2575_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 07:40:42'),
(52,28,0,'B9764D94 KBA','batch9 B9764D94 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 11:16 WIB\n\nRegulasi Uji\n\nB9764D94_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 11:16:08'),
(53,29,0,'B9764D94 Dinas','B9764D94 Dinas','## B9764D94 Dinas\nB9764D94_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 11:16:08'),
(54,30,0,'B9CBB680 KBA','batch9 B9CBB680 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 12:24 WIB\n\nRegulasi Uji\n\nB9CBB680_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 12:24:15'),
(55,31,0,'B9CBB680 Dinas','B9CBB680 Dinas','## B9CBB680 Dinas\nB9CBB680_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 12:24:15'),
(56,32,0,'B93354A9 KBA','batch9 B93354A9 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 12:43 WIB\n\nRegulasi Uji\n\nB93354A9_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 12:43:35'),
(57,33,0,'B93354A9 Dinas','B93354A9 Dinas','## B93354A9 Dinas\nB93354A9_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 12:43:35'),
(58,34,0,'B96C9BD8 KBA','batch9 B96C9BD8 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 12:50 WIB\n\nRegulasi Uji\n\nB96C9BD8_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 12:50:52'),
(59,35,0,'B96C9BD8 Dinas','B96C9BD8 Dinas','## B96C9BD8 Dinas\nB96C9BD8_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 12:50:52'),
(60,36,0,'B98CC2AA KBA','batch9 B98CC2AA KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 13:52 WIB\n\nRegulasi Uji\n\nB98CC2AA_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 13:52:31'),
(61,37,0,'B98CC2AA Dinas','B98CC2AA Dinas','## B98CC2AA Dinas\nB98CC2AA_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 13:52:31'),
(62,38,0,'B982F464 KBA','batch9 B982F464 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 17:22 WIB\n\nRegulasi Uji\n\nB982F464_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 17:22:47'),
(63,39,0,'B982F464 Dinas','B982F464 Dinas','## B982F464 Dinas\nB982F464_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 17:22:47'),
(64,40,0,'B97CBC43 KBA','batch9 B97CBC43 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 17:24 WIB\n\nRegulasi Uji\n\nB97CBC43_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 17:24:33'),
(65,41,0,'B97CBC43 Dinas','B97CBC43 Dinas','## B97CBC43 Dinas\nB97CBC43_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 17:24:33'),
(66,42,0,'B95B7692 KBA','batch9 B95B7692 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 17:26 WIB\n\nRegulasi Uji\n\nB95B7692_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 17:26:43'),
(67,43,0,'B95B7692 Dinas','B95B7692 Dinas','## B95B7692 Dinas\nB95B7692_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 17:26:43'),
(68,44,0,'B9ED1F23 KBA','batch9 B9ED1F23 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 17:51 WIB\n\nRegulasi Uji\n\nB9ED1F23_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 17:51:56'),
(69,45,0,'B9ED1F23 Dinas','B9ED1F23 Dinas','## B9ED1F23 Dinas\nB9ED1F23_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 17:51:56'),
(70,46,0,'B9789858 KBA','batch9 B9789858 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 21:00 WIB\n\nRegulasi Uji\n\nB9789858_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 21:00:14'),
(71,47,0,'B9789858 Dinas','B9789858 Dinas','## B9789858 Dinas\nB9789858_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 21:00:14'),
(72,48,0,'B982B603 KBA','batch9 B982B603 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 30/11/2026 21:18 WIB\n\nRegulasi Uji\n\nB982B603_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-11-30 21:18:26'),
(73,49,0,'B982B603 Dinas','B982B603 Dinas','## B982B603 Dinas\nB982B603_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-11-30 21:18:26'),
(74,50,0,'B9CFB206 KBA','batch9 B9CFB206 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 00:13 WIB\n\nRegulasi Uji\n\nB9CFB206_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 00:13:02'),
(75,51,0,'B9CFB206 Dinas','B9CFB206 Dinas','## B9CFB206 Dinas\nB9CFB206_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 00:13:02'),
(76,52,0,'B94A0925 KBA','batch9 B94A0925 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 00:14 WIB\n\nRegulasi Uji\n\nB94A0925_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 00:14:41'),
(77,53,0,'B94A0925 Dinas','B94A0925 Dinas','## B94A0925 Dinas\nB94A0925_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 00:14:41'),
(78,54,0,'B9FAAFC2 KBA','batch9 B9FAAFC2 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 00:18 WIB\n\nRegulasi Uji\n\nB9FAAFC2_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 00:18:15'),
(79,55,0,'B9FAAFC2 Dinas','B9FAAFC2 Dinas','## B9FAAFC2 Dinas\nB9FAAFC2_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 00:18:15'),
(80,56,0,'B91DF550 KBA','batch9 B91DF550 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 01:15 WIB\n\nRegulasi Uji\n\nB91DF550_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 01:15:47'),
(81,57,0,'B91DF550 Dinas','B91DF550 Dinas','## B91DF550 Dinas\nB91DF550_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 01:15:47'),
(82,58,0,'B980986D KBA','batch9 B980986D KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 01:18 WIB\n\nRegulasi Uji\n\nB980986D_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 01:18:30'),
(83,59,0,'B980986D Dinas','B980986D Dinas','## B980986D Dinas\nB980986D_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 01:18:30'),
(84,60,0,'B9DC38CF KBA','batch9 B9DC38CF KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 01:48 WIB\n\nRegulasi Uji\n\nB9DC38CF_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 01:48:14'),
(85,61,0,'B9DC38CF Dinas','B9DC38CF Dinas','## B9DC38CF Dinas\nB9DC38CF_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 01:48:14'),
(86,62,0,'B9206C0C KBA','batch9 B9206C0C KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 02:18 WIB\n\nRegulasi Uji\n\nB9206C0C_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 02:18:35'),
(87,63,0,'B9206C0C Dinas','B9206C0C Dinas','## B9206C0C Dinas\nB9206C0C_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 02:18:35'),
(88,64,0,'B99A60C8 KBA','batch9 B99A60C8 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 02:21 WIB\n\nRegulasi Uji\n\nB99A60C8_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 02:21:43'),
(89,65,0,'B99A60C8 Dinas','B99A60C8 Dinas','## B99A60C8 Dinas\nB99A60C8_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 02:21:43'),
(90,66,0,'B91E7D2C KBA','batch9 B91E7D2C KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 02:29 WIB\n\nRegulasi Uji\n\nB91E7D2C_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 02:29:47'),
(91,67,0,'B91E7D2C Dinas','B91E7D2C Dinas','## B91E7D2C Dinas\nB91E7D2C_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 02:29:47'),
(92,68,0,'B9435704 KBA','batch9 B9435704 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 02:31 WIB\n\nRegulasi Uji\n\nB9435704_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 02:31:00'),
(93,69,0,'B9435704 Dinas','B9435704 Dinas','## B9435704 Dinas\nB9435704_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 02:31:00'),
(94,70,0,'B9D5E472 KBA','batch9 B9D5E472 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 02:34 WIB\n\nRegulasi Uji\n\nB9D5E472_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 02:34:05'),
(95,71,0,'B9D5E472 Dinas','B9D5E472 Dinas','## B9D5E472 Dinas\nB9D5E472_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 02:34:05'),
(96,72,0,'B9816806 KBA','batch9 B9816806 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 02:37 WIB\n\nRegulasi Uji\n\nB9816806_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 02:37:31'),
(97,73,0,'B9816806 Dinas','B9816806 Dinas','## B9816806 Dinas\nB9816806_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 02:37:31'),
(98,74,0,'B9581301 KBA','batch9 B9581301 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 02:40 WIB\n\nRegulasi Uji\n\nB9581301_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 02:40:19'),
(99,75,0,'B9581301 Dinas','B9581301 Dinas','## B9581301 Dinas\nB9581301_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 02:40:19'),
(100,76,0,'B91382F0 KBA','batch9 B91382F0 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 20:28 WIB\n\nRegulasi Uji\n\nB91382F0_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 20:28:29'),
(101,77,0,'B91382F0 Dinas','B91382F0 Dinas','## B91382F0 Dinas\nB91382F0_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 20:28:29'),
(102,78,0,'B9018F21 KBA','batch9 B9018F21 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 20:30 WIB\n\nRegulasi Uji\n\nB9018F21_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 20:30:02'),
(103,79,0,'B9018F21 Dinas','B9018F21 Dinas','## B9018F21 Dinas\nB9018F21_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 20:30:02'),
(104,80,0,'B9691060 KBA','batch9 B9691060 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 20:32 WIB\n\nRegulasi Uji\n\nB9691060_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 20:32:10'),
(105,81,0,'B9691060 Dinas','B9691060 Dinas','## B9691060 Dinas\nB9691060_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 20:32:10'),
(106,82,0,'B9172434 KBA','batch9 B9172434 KBA','NOS\n\nKBA Batch 9\n\nTanggal: 01/12/2026 20:34 WIB\n\nRegulasi Uji\n\nB9172434_KBA_PHRASE adalah potongan pengetahuan untuk pengujian pencarian.',137,'2026-12-01 20:34:47'),
(107,83,0,'B9172434 Dinas','B9172434 Dinas','## B9172434 Dinas\nB9172434_DINAS_PHRASE adalah dokumen scope dinas.',67,'2026-12-01 20:34:47');
/*!40000 ALTER TABLE `ai_knowledge_chunks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_knowledge_docs`
--

DROP TABLE IF EXISTS `ai_knowledge_docs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_knowledge_docs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `doc_code` varchar(80) NOT NULL,
  `title` varchar(255) NOT NULL,
  `scope` enum('umum','dinas','kemenag') NOT NULL DEFAULT 'umum',
  `category` varchar(60) NOT NULL DEFAULT 'regulasi',
  `format` varchar(20) NOT NULL DEFAULT 'md',
  `tags` varchar(500) NOT NULL DEFAULT '',
  `metadata_json` text DEFAULT NULL,
  `content` longtext NOT NULL,
  `priority` tinyint(3) unsigned NOT NULL DEFAULT 5,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_builtin` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_aika_doc_code` (`doc_code`),
  KEY `idx_aika_scope_cat_active` (`scope`,`category`,`is_active`)
) ENGINE=InnoDB AUTO_INCREMENT=84 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_knowledge_docs`
--

LOCK TABLES `ai_knowledge_docs` WRITE;
/*!40000 ALTER TABLE `ai_knowledge_docs` DISABLE KEYS */;
INSERT INTO `ai_knowledge_docs` VALUES
(1,'DINAS-PERMENDIKDASMEN-10-2025','Permendikdasmen No. 10 Tahun 2025 — Standar Kompetensi Lulusan (SKL)','dinas','regulasi','md','permendikdasmen 10 2025, 010/2025, skl, standar kompetensi lulusan, 8 dimensi profil lulusan, keimanan, kewargaan, penalaran kritis, kreativitas, kolaborasi, kemandirian, kesehatan, komunikasi','{\"nomor\":\"Permendikdasmen No. 10 Tahun 2025\",\"tahun\":2025,\"lembaga\":\"Kemendikdasmen\",\"menggantikan\":\"Permendikbudristek No. 5 Tahun 2022\"}','## Ringkasan Regulasi Permendikdasmen No. 10 Tahun 2025 (SKL)\nPeraturan Menteri Pendidikan Dasar dan Menengah (Permendikdasmen) Nomor 10 Tahun 2025 menetapkan **Standar Kompetensi Lulusan (SKL)** pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah (menggantikan Permendikbudristek No. 5 Tahun 2022). SKL menjadi acuan utama pengembangan Standar Isi, Standar Proses, Standar Penilaian, dan Capaian Pembelajaran.\n\n## 8 Dimensi Profil Lulusan (Permendikdasmen 10/2025)\nSeluruh proses pendidikan diarahkan membentuk **8 Dimensi Profil Lulusan**:\n1. **Keimanan dan Ketakwaan terhadap Tuhan Yang Maha Esa** — berakhlak mulia, menjalankan ajaran agama, menghargai keragaman keyakinan.\n2. **Kewargaan** — sadar hak dan kewajiban, cinta tanah air, menjunjung demokrasi, inklusif, dan peduli sosial-global.\n3. **Penalaran Kritis** — berpikir logis, analitis, evaluatif, berbasis bukti untuk memecahkan masalah nyata.\n4. **Kreativitas** — menghasilkan gagasan, karya, atau solusi orisinal dan bermanfaat secara fleksibel.\n5. **Kolaborasi** — mampu bekerja sama secara efektif, berbagi peran, berempati, dan berkontribusi dalam tim.\n6. **Kemandirian** — bertanggung jawab atas proses dan hasil belajar, mampu meregulasi diri dan mengambil keputusan.\n7. **Kesehatan** — menjaga kebugaran fisik, kesehatan mental, pola hidup bersih-sehat, dan keseimbangan hidup.\n8. **Komunikasi** — menyampaikan dan menyimak gagasan secara lisan, tulisan, maupun multimodal secara santun dan efektif.\n\n## Implikasi bagi Guru & Perangkat Ajar\nSetiap Tujuan Pembelajaran (TP), Modul Ajar, projek kokurikuler, dan asesmen harus memetakan secara eksplisit **Dimensi Profil Lulusan** yang ditumbuhkan (umumnya 2–4 dimensi utama per topik agar fokus dan terukur, bukan mencantumkan seluruh 8 dimensi tanpa aktivitas nyata).',10,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(2,'DINAS-PERMENDIKDASMEN-12-2025','Permendikdasmen No. 12 Tahun 2025 — Standar Isi','dinas','regulasi','md','permendikdasmen 12 2025, 012/2025, standar isi, ruang lingkup materi, bahan kajian, muatan wajib, kurikulum','{\"nomor\":\"Permendikdasmen No. 12 Tahun 2025\",\"tahun\":2025,\"lembaga\":\"Kemendikdasmen\"}','## Ringkasan Regulasi Permendikdasmen No. 12 Tahun 2025 (Standar Isi)\nPermendikdasmen Nomor 12 Tahun 2025 mengatur **Standar Isi** pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah. Standar Isi menetapkan kriteria minimal **ruang lingkup materi (bahan kajian)** yang wajib dipelajari peserta didik untuk mencapai Standar Kompetensi Lulusan (Permendikdasmen 10/2025).\n\n## Prinsip Perumusan Ruang Lingkup Materi\n1. **Muatan Wajib Peraturan Perundang-undangan:** Pendidikan agama, pendidikan Pancasila, bahasa, matematika, IPA, IPS, seni budaya, PJOK, keterampilan/kejuruan, dan muatan lokal.\n2. **Konsep Keilmuan Esensial:** Fokus pada materi esensial dan mendalam (tidak padat hafalan dangkal) agar mendukung *Deep Learning* (Pembelajaran Mendalam).\n3. **Kesesuaian Jalur, Jenjang, dan Fase Perkembangan:** Kedalaman dan keluasan materi disusun progresif dari PAUD hingga SMA/MA/SMK.\n\n## Panduan Penggunaan bagi Guru\nSaat menyusun ATP, Ringkasan Materi, atau Bank Soal, guru wajib memprioritaskan **konsep esensial** dalam ruang lingkup materi sesuai fase, mengaitkannya dengan konteks nyata peserta didik, serta menghindari materi yang keluar dari lingkup fase/jenjang.',9,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(3,'DINAS-PERMENDIKDASMEN-13-2025','Permendikdasmen No. 13 Tahun 2025 — Perubahan Kurikulum (Deep Learning, Koding & AI)','dinas','kurikulum','md','permendikdasmen 13 2025, 013/2025, kurikulum, deep learning, pembelajaran mendalam, koding, kecerdasan artifisial, ai, kokurikuler, intrakurikuler, ekstrakurikuler','{\"nomor\":\"Permendikdasmen No. 13 Tahun 2025\",\"tahun\":2025,\"lembaga\":\"Kemendikdasmen\",\"mengubah\":\"Permendikbudristek No. 12 Tahun 2024\"}','## Ringkasan Regulasi Permendikdasmen No. 13 Tahun 2025\nPermendikdasmen Nomor 13 Tahun 2025 merupakan **Perubahan atas Permendikbudristek Nomor 12 Tahun 2024 tentang Kurikulum** pada PAUD, Pendidikan Dasar, dan Pendidikan Menengah. Regulasi ini menegaskan keberlanjutan kurikulum nasional tanpa pergantian kurikulum secara radikal, sambil menguatkan kualitas pembelajaran.\n\n## Poin Perubahan Utama Permendikdasmen 13/2025\n1. **Penguatan Pendekatan Pembelajaran Mendalam (*Deep Learning*):** Mengarahkan kegiatan intrakurikuler dan kokurikuler pada pemahaman konsep mendalam, transfer pengetahuan ke situasi nyata, dan refleksi belajar.\n2. **Mata Pelajaran Pilihan Koding dan Kecerdasan Artifisial (KKA / AI):** Diterapkan secara bertahap mulai Tahun Ajaran 2025/2026 (kelas tinggi SD/MI serta jenjang SMP/MTs dan SMA/MA/SMK) sesuai kesiapan satuan pendidikan untuk membekali literasi digital, berpikir komputasional, dan etika AI.\n3. **Fleksibilitas Kokurikuler & Penguatan Karakter:** Kegiatan kokurikuler dirancang fleksibel untuk menumbuhkan **8 Dimensi Profil Lulusan** (tidak kaku pada satu pola projek saja, dapat berbentuk pembelajaran kolaboratif lintas disiplin maupun kegiatan kontekstual sekolah).\n4. **Struktur Kurikulum Satuan Pendidikan (KSP):** Satuan pendidikan menyusun KSP yang kontekstual dengan karakteristik peserta didik, visi-misi, dan sumber daya lokal.',10,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(4,'DINAS-PERMENDIKDASMEN-01-2026','Permendikdasmen No. 1 Tahun 2026 — Standar Proses Pembelajaran Mendalam','dinas','pedagogi','md','permendikdasmen 1 2026, 001/2026, standar proses, perencanaan pembelajaran, pelaksanaan, penilaian proses, berkesadaran, mindful, bermakna, meaningful, menggembirakan, joyful, deep learning, memahami, mengaplikasi, merefleksi','{\"nomor\":\"Permendikdasmen No. 1 Tahun 2026\",\"tahun\":2026,\"berlaku\":\"2026-01-05\",\"lembaga\":\"Kemendikdasmen\",\"menggantikan\":\"Permendikbudristek No. 16 Tahun 2022\"}','## Ringkasan Regulasi Permendikdasmen No. 1 Tahun 2026 (Standar Proses)\nPermendikdasmen Nomor 1 Tahun 2026 (mulai berlaku 5 Januari 2026) mengatur **Standar Proses** pada PAUD, Pendidikan Dasar, dan Pendidikan Menengah, menggantikan Permendikbudristek No. 16 Tahun 2022. Standar Proses mencakup tiga tahapan utuh: **Perencanaan Pembelajaran**, **Pelaksanaan Pembelajaran**, dan **Penilaian Proses Pembelajaran**.\n\n## 3 Prinsip Utama Pembelajaran Mendalam (*Deep Learning*)\nPelaksanaan pembelajaran wajib memenuhi tiga prinsip berikut:\n1. **Berkesadaran (*Mindful*):** Peserta didik memahami tujuan belajarnya, hadir utuh secara mental, aktif mengatur strategi belajar sendiri (*self-regulation*), dan menyadari proses berpikirnya.\n2. **Bermakna (*Meaningful*):** Materi terhubung dengan pengalaman, konteks kehidupan nyata, lintas disiplin ilmu, dan manfaat aplikatif sehingga membangun pemahaman konseptual jangka panjang (bukan hafalan sesaat).\n3. **Menggembirakan (*Joyful*):** Suasana belajar aman secara psikologis, positif, inklusif, menantang sesuai kemampuan, dan menumbuhkan rasa ingin tahu serta motivasi intrinsik.\n\n## Pengalaman Belajar & Komponen Minimal Perencanaan (RPP / Modul Ajar)\n- **Komponen minimal Perencanaan Pembelajaran:** (1) Tujuan Pembelajaran, (2) Langkah-langkah / Skenario Pembelajaran, dan (3) Asesmen Pembelajaran.\n- **Alur Pengalaman Belajar *Deep Learning*:**\n  - **Memahami:** membangun konsep esensial, mengaitkan pengetahuan awal, eksplorasi inkuiri.\n  - **Mengaplikasi:** menerapkan konsep pada masalah kontekstual/proyek/studi kasus nyata.\n  - **Merefleksi:** mengevaluasi proses dan hasil belajar, menyimpulkan makna, serta merencanakan tindak lanjut perbaikan diri.\n- **Penilaian Proses:** Dilaksanakan berkelanjutan (asesmen awal/diagnostik, formatif sebagai umpan balik selama proses, dan sumatif untuk mengukur ketercapaian TP secara holistik).',10,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(5,'DINAS-BSKAP-046-2025','SK Kepala BSKAP No. 046/H/KR/2025 — Capaian Pembelajaran (CP) PAUD & Fase A–F','dinas','kurikulum','md','bskap 046 2025, 046/H/KR/2025, capaian pembelajaran, cp, fase fondasi, fase a, fase b, fase c, fase d, fase e, fase f, atp, tujuan pembelajaran','{\"nomor\":\"Kepka BSKAP No. 046\\/H\\/KR\\/2025\",\"tanggal\":\"2025-07-16\",\"lembaga\":\"BSKAP Kemendikdasmen\",\"mencabut\":\"Kepka BSKAP No. 32\\/H\\/KR\\/2024\"}','## Ringkasan SK Kepala BSKAP No. 046/H/KR/2025 (Capaian Pembelajaran)\nKeputusan Kepala BSKAP Kemendikdasmen Nomor **046/H/KR/2025** (ditetapkan 16 Juli 2025) menetapkan **Capaian Pembelajaran (CP)** pada PAUD, Pendidikan Dasar, dan Pendidikan Menengah serta mencabut SK BSKAP No. 32/H/KR/2024. CP adalah kompetensi pembelajaran yang harus dicapai peserta didik pada setiap fase perkembangan.\n\n## Pemetaan Fase Pembelajaran\n- **Fase Fondasi:** PAUD (TK/RA/KB) — fokus pada 6 kemampuan fondasi & transisi mulus ke SD/MI.\n- **Fase A:** Kelas I–II SD/MI\n- **Fase B:** Kelas III–IV SD/MI\n- **Fase C:** Kelas V–VI SD/MI\n- **Fase D:** Kelas VII–IX SMP/MTs\n- **Fase E:** Kelas X SMA/MA/SMK\n- **Fase F:** Kelas XI–XII SMA/MA/SMK\n\n## Tata Cara Menurunkan CP (BSKAP 046/2025) ke TP dan ATP\n1. **Analisis Elemen CP:** Identifikasi kompetensi (kata kerja operasional) dan konten/lingkup materi esensial di setiap elemen mapel pada fase terkait.\n2. **Rumuskan Tujuan Pembelajaran (TP):** Gabungkan Kompetensi + Lingkup Materi (+ Variasi/Konteks bila perlu) dalam kalimat yang operasional dan dapat diukur.\n3. **Susun Alur Tujuan Pembelajaran (ATP):** Urutkan TP secara logis dari konkret ke abstrak, sederhana ke kompleks, dan lintas semester dalam satu fase, lengkap dengan alokasi JP dan pemetaan Dimensi Profil Lulusan.\n4. **Catatan Akurasi:** Bila redaksi verbatim CP mapel spesifik belum diunggah ke Perpustakaan KBA, susun turunan TP/ATP selaras struktur elemen BSKAP 046/2025 dan ingatkan guru untuk memverifikasi bunyi redaksi CP pada lampiran resmi mapel terkait.',10,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(6,'DINAS-BSKAP-058-2025','SK Kepala BSKAP No. 058/H/KR/2025 — Alur Perkembangan Kompetensi','dinas','kurikulum','md','bskap 058 2025, 058/H/KR/2025, alur perkembangan kompetensi, 8 dimensi profil lulusan, subdimensi, berkembang, cakap, mahir, kokurikuler','{\"nomor\":\"Kepka BSKAP No. 058\\/H\\/KR\\/2025\",\"tahun\":2025,\"lembaga\":\"BSKAP Kemendikdasmen\"}','## Ringkasan SK Kepala BSKAP No. 058/H/KR/2025 (Alur Perkembangan Kompetensi)\nKeputusan Kepala BSKAP Nomor **058/H/KR/2025** menetapkan **Alur Perkembangan Kompetensi** dari PAUD hingga Pendidikan Menengah sebagai panduan operasional untuk memetakan, menumbuhkan, dan menilai ketercapaian **8 Dimensi Profil Lulusan** (Permendikdasmen 10/2025) dalam kerangka Pembelajaran Mendalam (*Deep Learning*).\n\n## Struktur Tahapan Perkembangan Kompetensi\nSetiap dimensi profil lulusan diuraikan ke dalam **subdimensi** dan **tahapan progresi kompetensi** secara bertingkat sesuai jenjang/fase:\n- **Tahap Awal / Berkembang:** Peserta didik mulai mengenal dan mempraktikkan kompetensi dengan bimbingan/scaffolding terstruktur dari guru.\n- **Tahap Cakap:** Peserta didik mampu menerapkan kompetensi secara mandiri pada berbagai konteks pembelajaran sehari-hari.\n- **Tahap Mahir:** Peserta didik mampu mentransfer, mengevaluasi, mengkreasi solusi baru, serta menjadi teladan/penggerak bagi lingkungan sekitarnya.\n\n## Penerapan dalam Asesmen & Rubrik\nGuru menggunakan Alur Perkembangan Kompetensi BSKAP 058/2025 untuk merancang **rubrik observasi kokurikuler**, indikator karakter pada Modul Ajar, serta deskripsi capaian kualitatif yang menggambarkan kemajuan nyata peserta didik (bukan sekadar angka kognitif).',9,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(7,'KEMENAG-KMA-1503-2025-KBC','KMA No. 1503 Tahun 2025 — Implementasi Kurikulum Madrasah (Deep Learning & KBC)','kemenag','regulasi','md','kma 1503 2025, kma 450 2024, kemenag, madrasah, kurikulum berbasis cinta, kbc, panca cinta, deep learning, ra, mi, mts, ma, mak, moderasi beragama, growth mindset','{\"nomor\":\"KMA No. 1503 Tahun 2025\",\"tahun\":2025,\"lembaga\":\"Kementerian Agama RI\",\"mengubah\":\"KMA No. 450 Tahun 2024\"}','## Ringkasan KMA No. 1503 Tahun 2025 (Kurikulum Madrasah & KBC)\nKeputusan Menteri Agama (KMA) Nomor **1503 Tahun 2025** merupakan pembaruan atas KMA Nomor 450 Tahun 2024 tentang *Pedoman Implementasi Kurikulum pada RA, MI, MTs, MA, dan MAK*. KMA 1503/2025 mensinergikan transformasi pendidikan madrasah melalui dua pilar terpadu:\n1. **Pembelajaran Mendalam (*Deep Learning*):** Berkesadaran (*mindful*), bermakna (*meaningful*), dan menggembirakan (*joyful*).\n2. **Kurikulum Berbasis Cinta (KBC):** Penguatan dimensi afektif, karakter spiritual, nilai kemanusiaan, moderasi beragama, dan kepedulian ekologis di madrasah.\n\n## Landasan Panca Cinta dalam KBC (KMA 1503/2025)\nKurikulum Berbasis Cinta bukan mata pelajaran berdiri sendiri, melainkan **ruh/jiwa pedagogis** yang diintegrasikan ke intrakurikuler, kokurikuler, ekstrakurikuler, dan budaya madrasah melalui **Panca Cinta**:\n1. **Cinta Allah SWT dan Rasulullah SAW** (*Sumber Cinta*): menumbuhkan ketauhidan, keikhlasan, ibadah yang penuh kesadaran, dan keteladanan akhlak Nabi.\n2. **Cinta Diri Sendiri dan Sesama Manusia** (*Tali Cinta*): menghargai martabat diri, berbakti kepada orang tua & guru, empati, anti-perundungan, moderat, dan toleran dalam keberagaman.\n3. **Cinta Ilmu** (*Tanda Cinta*): semangat belajar sepanjang hayat, rasa ingin tahu, berpikir kritis-ilmiah, jujur akademik, dan berkarya manfaat.\n4. **Cinta Lingkungan** (*Ekoteologi / Tanda Cinta*): kesadaran menjaga kelestarian alam, kebersihan madrasah, hemat energi/air, dan tanggung jawab sebagai khalifah di bumi.\n5. **Cinta Tanah Air** (*Hubbul Wathan*): nasionalisme, menjaga keutuhan NKRI, menghargai budaya bangsa, dan berkontribusi positif bagi masyarakat.\n\n## Paradigma Pendidik Madrasah (*Growth Mindset*)\nImplementasi KMA 1503/2025 menekankan pergeseran pola pikir guru ke ***growth mindset*** dan pendekatan humanis **\"mengajar dengan cinta, bukan menghajar\"** — membangun iklim belajar yang penuh kasih sayang, aman, menghargai keunikan tiap murid, namun tetap menjaga standar mutu akademik yang tinggi.',10,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(8,'KEMENAG-DIRJEN-6077-2025-KBC','Kepdirjen Pendis No. 6077 Tahun 2025 — Panduan Kurikulum Berbasis Cinta (KBC)','kemenag','kurikulum','md','6077 2025, kma 6077, kepdirjen pendis 6077, panduan kbc, kurikulum berbasis cinta, compassionate teaching, discovery dream design, integrasi sains spiritual, rahmatan lil alamin, budaya madrasah','{\"nomor\":\"Keputusan Dirjen Pendis No. 6077 Tahun 2025\",\"tahun\":2025,\"lembaga\":\"Ditjen Pendidikan Islam Kemenag RI\"}','## Ringkasan Kepdirjen Pendis No. 6077 Tahun 2025 (Panduan KBC)\nKeputusan Direktur Jenderal Pendidikan Islam Nomor **6077 Tahun 2025** menetapkan **Panduan Kurikulum Berbasis Cinta (KBC)** bagi seluruh madrasah (MI, MTs, MA/MAK) dan lembaga pendidikan Islam untuk menerjemahkan nilai kasih sayang, empati, harmoni, dan tanggung jawab ekologis ke dalam praktik pembelajaran nyata.\n\n## Prinsip Pedagogi Cinta (*Compassionate Teaching*)\n1. **Memanusiakan Peserta Didik:** Memandang murid sebagai manusia seutuhnya (potensi intelektual, emosi, latar belakang sosial, kebutuhan psikologis, dan kesulitan belajar) tanpa mengorbankan ketegasan dan kualitas akademik.\n2. **Integrasi Sains dan Spiritual (*Rahmatan lil \'Alamin*):** Ilmu pengetahuan (Matematika, IPA, IPS, Bahasa, Informatika, maupun PAI) tidak diajarkan sebagai hafalan kaku semata, tetapi sebagai jalan mengenal kebesaran Allah SWT (*ayat kauniyah & qauliyah*) serta menghadirkan kebermanfaatan bagi sesama dan alam semesta.\n3. **Kerangka Pengalaman *Discovery – Dream – Design*:**\n   - **Discovery (Menemukan):** Menggali pengalaman positif, potensi diri, serta fenomena nyata/masalah kehidupan yang relevan.\n   - **Dream (Membayangkan):** Membangun visi kebaikan, solusi kreatif, dan cita-cita kebermanfaatan bagi diri, sesama, lingkungan, dan bangsa.\n   - **Design (Merancang & Mewujudkan):** Merancang aksi nyata, proyek kolaboratif, atau pembiasaan konkret yang dapat dipraktikkan di kelas maupun madrasah.\n\n## Integrasi KBC ke Dalam Perangkat Ajar & Budaya Madrasah\n- **Intrakurikuler:** Sisipkan minimal 1–2 tema **Panca Cinta** secara alami ke dalam pertanyaan pemantik, studi kasus/konteks soal, aktivitas kolaborasi, dan refleksi penutup (jangan ditempel artifisial).\n- **Kokurikuler & Ekstrakurikuler:** Projek tematik lintas mapel berbasis aksi nyata (ekoteologi/madrasah hijau, toleransi & anti-bullying, literasi digital beretika, bakti sosial).\n- **Iklim & Budaya Madrasah:** Komunikasi guru yang empatik, disiplin positif, pembiasaan salam/doa/literasi, dan ruang kelas yang aman serta inklusif.',10,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(9,'PED-BLOOM-SOLO-HOTS','Taksonomi Bloom Revisi (C1–C6), Taksonomi SOLO & Kaidah Soal HOTS/AKM NOS CBT','umum','asesmen','md','taksonomi bloom, c1, c2, c3, c4, c5, c6, kko, kata kerja operasional, solo, hots, akm, kisi-kisi, kartu soal, pilihan ganda, kompleks, menjodohkan, isian, uraian','{\"kategori\":\"Pedagogi & Asesmen\",\"berlaku\":\"Lintas Lembaga (Dinas & Kemenag)\"}','## Taksonomi Bloom Revisi (C1–C6) & Kata Kerja Operasional (KKO)\n- **C1 Mengingat (LOTS):** menyebutkan, mengidentifikasi, mendefinisikan, mendaftar.\n- **C2 Memahami (LOTS):** menjelaskan, merangkum, mengklasifikasikan, membandingkan, menafsirkan.\n- **C3 Menerapkan (MOTS):** menghitung, menggunakan, mendemonstrasikan, memecahkan masalah rutin.\n- **C4 Menganalisis (HOTS):** menelaah, menguraikan hubungan sebab-akibat, membedakan fakta & opini, mendiagnosis pola/data.\n- **C5 Mengevaluasi (HOTS):** menilai, mengkritisi, memvalidasi argumen, memutuskan pilihan terbaik berdasarkan kriteria.\n- **C6 Mencipta (HOTS):** merancang, menyusun strategi/solusi baru, memodifikasi, merumuskan hipotesis/karya orisinal.\n\n## Taksonomi SOLO (Pendukung Pembelajaran Mendalam)\nDigunakan untuk mengukur kedalaman pemahaman (selaras *Deep Learning*):\n1. **Prastruktural:** Belum memahami konsep.\n2. **Unistruktural:** Memahami 1 aspek terpisah.\n3. **Multistruktural:** Memahami beberapa aspek tetapi belum menghubungkannya.\n4. **Relasional:** Mampu menghubungkan berbagai konsep menjadi satu kesatuan bermakna (target minimal *Deep Learning*).\n5. **Abstrak Diperluas (*Extended Abstract*):** Mampu mentransfer dan menggeneralisasi konsep ke situasi baru lintas konteks.\n\n## Kaidah Penulisan Soal HOTS / AKM (5 Format NOS CBT)\n1. Wajib berbasis **stimulus kontekstual** (teks informasi, grafik, tabel data, studi kasus nyata, atau fenomena sosial/sains).\n2. Mengukur transfer konsep (C4–C6), bukan sekadar mengingat hafalan.\n3. Pengecoh (*distractor*) pada PG Tunggal & PG Kompleks harus homogen, logis, panjang relatif seimbang, dan tanpa petunjuk jawaban terselubung.\n4. Mendukung 5 bentuk soal NOS CBT: **Pilihan Ganda Tunggal**, **Pilihan Ganda Kompleks** (multi-jawaban benar / Benar-Salah), **Menjodohkan**, **Isian Singkat**, dan **Uraian/Esai** beserta pedoman penskoran.',9,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(10,'ASE-KKTP-RUBRIK-DIF','Panduan KKTP, Rubrik Penilaian, Pembelajaran Berdiferensiasi, Remedial & Pengayaan','umum','asesmen','md','kktp, kriteria ketercapaian tujuan pembelajaran, rubrik, asesmen formatif, asesmen sumatif, diferensiasi, konten, proses, produk, remedial, pengayaan','{\"kategori\":\"Asesmen & Pedagogi\",\"berlaku\":\"Lintas Lembaga (Dinas & Kemenag)\"}','## Kriteria Ketercapaian Tujuan Pembelajaran (KKTP)\nKKTP menggantikan pendekatan KKM angka tunggal kaku dengan kriteria deskriptif yang transparan. Pendidik dapat memilih 3 pendekatan:\n1. **Deskripsi Kriteria:** Daftar indikator memadai / tidak memadai.\n2. **Rubrik (Sangat Dianjurkan):** Skala 4 tingkat (*Perlu Bimbingan*, *Cukup*, *Baik*, *Sangat Baik*) dengan deskriptor perilaku terukur.\n3. **Interval Nilai:** Misal 0–40% (belum mencapai, remedial seluruh bagian), 41–65% (belum mencapai, remedial bagian tertentu), 66–85% (mencapai ketuntasan), 86–100% (mencapai, perlu pengayaan/tantangan).\n\n## Pembelajaran Berdiferensiasi\nMemenuhi keragaman kesiapan belajar, minat, dan profil belajar peserta didik melalui:\n- **Diferensiasi Konten:** Variasi tingkat kompleksitas bacaan/sumber belajar (infografis, video, teks bertingkat).\n- **Diferensiasi Proses:** Variasi strategi & pendampingan (*scaffolding* intensif untuk yang perlu bimbingan, eksplorasi mandiri/tutor sebaya untuk yang mahir).\n- **Diferensiasi Produk:** Pilihan bentuk unjuk kerja (esai, poster, presentasi, video singkat, model/simulasi) dengan tetap mengacu pada rubrik TP yang sama.\n\n## Tindak Lanjut Remedial & Pengayaan\n- **Remedial:** Bukan sekadar mengulang soal yang sama, melainkan pembelajaran ulang terfokus pada konsep miskonsepsi, bimbingan individual/kelompok kecil, atau tutor sebaya.\n- **Pengayaan:** Tugas eksplorasi mendalam, studi kasus tingkat lanjut (SOLO *Extended Abstract*), atau proyek mini terapan.',8,1,1,NULL,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(11,'KEMENAG-KURMA-ANATOMI-2025','Anatomi Kanonis & Juknis Penyusunan Kurikulum Madrasah (KURMA) 2025 — KMA 450/2024 jo. KMA 1503/2025','kemenag','kurikulum','md','kurma,kom,madrasah,kma 450 2024,kma 1503 2025,kbc,panca cinta,8 dpl,dirjen pendis 6077,dirjen pendis 9941,dirjen pendis 4860,bskap 046 2025,struktur kurikulum','{\"regulasi\":\"KMA 450\\/2024 jo. KMA 1503\\/2025, Pendis 6077 & 9941\\/2025, BSKAP 046\\/H\\/KR\\/2025\",\"versi\":\"2026\\/2027\"}','# Anatomi Kanonis & Juknis Penyusunan Kurikulum Madrasah (KURMA) 2026/2027\n\n## 1. Landasan Hukum Kanonis Madrasah\n- **KMA Nomor 450 Tahun 2024** tentang Pedoman Implementasi Kurikulum pada RA, MI, MTs, MA, dan MAK.\n- **KMA Nomor 1503 Tahun 2025** tentang Perubahan atas KMA 450 Tahun 2024 yang memperkuat pendekatan **Pembelajaran Mendalam (*Deep Learning*)** dan **Kurikulum Berbasis Cinta (KBC)**.\n- **Kepdirjen Pendis Nomor 6077 Tahun 2025** tentang Panduan Kurikulum Berbasis Cinta (KBC) di Madrasah.\n- **Kepdirjen Pendis Nomor 9941 Tahun 2025** tentang Capaian Pembelajaran (CP) PAI dan Bahasa Arab pada Madrasah (pembaruan dari 3302/2024).\n- **Kepdirjen Pendis Nomor 4860 Tahun 2026** tentang Pedoman Kalender Pendidikan Madrasah Tahun Ajaran 2026/2027.\n- **Kepka BSKAP Nomor 046/H/KR/2025** tentang Capaian Pembelajaran (CP) Mata Pelajaran Umum PAUD, Dikdas, dan Dikmen.\n- **Permendikdasmen Nomor 9, 10, 11, 12, 13 Tahun 2025** (TKA, SKL 8 Dimensi Profil Lulusan, Beban Kerja Guru, Standar Isi, Perubahan Kurikulum) dan **Permendikdasmen Nomor 1 Tahun 2026** (Standar Proses Pembelajaran Mendalam).\n\n## 2. Kerangka Karakter & Kokurikuler Madrasah (8 DPL + KBC / Panca Cinta)\nPenguatan karakter dan kegiatan kokurikuler pada Madrasah mengintegrasikan secara utuh:\n1. **8 Dimensi Profil Lulusan (8 DPL)**: (1) Keimanan dan Ketakwaan kepada Tuhan YME, (2) Kewargaan, (3) Penalaran Kritis, (4) Kreativitas, (5) Kolaborasi, (6) Kemandirian, (7) Kesehatan, dan (8) Komunikasi.\n2. **Kurikulum Berbasis Cinta (KBC) — Panca Cinta**:\n   - **Cinta Allah SWT dan Rasul-Nya** (tauhid, ibadah sadar, akhlak karimah).\n   - **Cinta Ilmu** (rasa ingin tahu mendalam, literasi, riset, moderasi beragama).\n   - **Cinta Lingkungan** (ekoteologi, kepedulian alam, madrasah bersih & lestari).\n   - **Cinta Diri dan Sesama** (empati, anti-perundungan, ukhuwah islamiyah/basyariyah/wathaniyah).\n   - **Cinta Tanah Air** (nasionalisme religius, merawat kebinekaan NKRI).\n\n## 3. Prinsip Penyusunan Dokumen KURMA\n1. **Berpusat pada Peserta Didik**: menjawab keragaman tahap perkembangan, potensi, dan kebutuhan belajar murid madrasah.\n2. **Kontekstual**: mencerminkan kekhasan sosial-budaya, geografis, ekosistem pesantren/masyarakat sekitar, dan aset nyata madrasah.\n3. **Esensial**: memuat informasi pokok yang operasional dan langsung menjadi rujukan guru — hindari salin-tempel teori umum.\n4. **Akuntabel**: berbasis data aktual peserta didik, PTK, sarpras, serta hasil rapat evaluasi tahun ajaran sebelumnya.\n5. **Melibatkan Pemangku Kepentingan**: disusun bersama Komite Madrasah, orang tua, tokoh masyarakat, dan disupervisi Pengawas Madrasah.\n\n## 4. Struktur Bab Kanonis KURMA\n- **Halaman Awal**: Cover berlogo madrasah, Lembar Pengesahan (Kepala Madrasah, Komite Madrasah, Kepala Kantor Kemenag Kab./Kota u.b. Kasi Penmad), Kata Pengantar, Daftar Isi.\n- **BAB I — Karakteristik Madrasah**: (1.1) Profil peserta didik & PTK berbasis data riil; (1.2) Konteks sosial-budaya, geografis, dan kemitraan; (1.3) Analisis SWOT, kekhasan madrasah, dan fokus perbaikan tahun berjalan.\n- **BAB II — Visi, Misi, dan Tujuan Madrasah**: (2.1) Visi; (2.2) Misi; (2.3) Tujuan jangka pendek & menengah yang terhubung langsung dengan 8 DPL + Panca Cinta KBC.\n- **BAB III — Pengorganisasian Pembelajaran**: (3.1) Intrakurikuler (rumpun PAI: Al-Qur\'an Hadis, Akidah Akhlak, Fikih, SKI + Bahasa Arab + mapel umum + pilihan Koding & AI + Mulok keagamaan/daerah); (3.2) Kokurikuler (8 DPL + KBC); (3.3) Ekstrakurikuler & pembiasaan harian.\n- **BAB IV — Perencanaan Pembelajaran**: (4.1) Ruang lingkup madrasah (CP PAI/B.Arab Pendis 9941/2025 + CP Umum BSKAP 046/H/KR/2025 → TP → ATP berbasis *Deep Learning* Mindful-Meaningful-Joyful); (4.2) Ruang lingkup kelas, asesmen diagnostik/formatif/sumatif, KKTP, kesiapan TKA (Permendikdasmen 9/2025); (4.3) Kriteria kenaikan kelas, kelulusan, dan mutasi.\n- **BAB V — Pendampingan, Evaluasi, dan Pengembangan Profesional**: supervisi akademik kepala/pengawas, KKG/MGMP madrasah, refleksi kurikulum jangka pendek (semester) & jangka panjang (4–5 tahun).\n- **Lampiran**: Kalender Pendidikan, SK Tim Pengembang Kurikulum, Berita Acara Rapat Evaluasi Kurikulum.',10,1,1,NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(12,'DINAS-KSP-ANATOMI-2025','Anatomi Kanonis & Juknis Penyusunan Kurikulum Satuan Pendidikan (KSP) Revisi 2025 — BSKAP Kemendikdasmen','dinas','kurikulum','md','ksp,kosp,dinas,permendikbudristek 12 2024,permendikdasmen 13 2025,permendikdasmen 10 2025,permendikdasmen 1 2026,bskap,8 dpl,deep learning,koding ai','{\"regulasi\":\"Permendikbudristek 12\\/2024 jo. Permendikdasmen 13\\/2025 & Panduan BSKAP 2025\",\"versi\":\"2025\\/2026\"}','# Anatomi Kanonis & Juknis Penyusunan Kurikulum Satuan Pendidikan (KSP) 2025/2026\n\n## 1. Landasan Hukum Kanonis Sekolah Umum (Dinas Pendidikan)\n- **Permendikbudristek Nomor 12 Tahun 2024** tentang Kurikulum pada PAUD, Jenjang Pendidikan Dasar, dan Jenjang Pendidikan Menengah (mengganti istilah KOSP menjadi KSP).\n- **Permendikdasmen Nomor 10 Tahun 2025** tentang Standar Kompetensi Lulusan (SKL — menetapkan **8 Dimensi Profil Lulusan**).\n- **Permendikdasmen Nomor 12 Tahun 2025** tentang Standar Isi.\n- **Permendikdasmen Nomor 13 Tahun 2025** tentang Perubahan atas Permendikbudristek 12/2024 (penguatan *Deep Learning*, penyesuaian kokurikuler, dan mata pelajaran pilihan **Koding dan Kecerdasan Artifisial / AI**).\n- **Permendikdasmen Nomor 1 Tahun 2026** tentang Standar Proses Pembelajaran Mendalam.\n- **SK Kepala BSKAP No. 046/H/KR/2025** (Capaian Pembelajaran) & **No. 058/H/KR/2025** (Alur Perkembangan Kompetensi) serta **Panduan Pengembangan KSP Edisi Revisi 2025**.\n\n## 2. 8 Dimensi Profil Lulusan & Pembelajaran Mendalam (*Deep Learning*)\n1. **8 Dimensi Profil Lulusan (8 DPL)**: Keimanan dan Ketakwaan kepada Tuhan YME, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, dan Komunikasi.\n2. **Tiga Pilar Pembelajaran Mendalam**:\n   - **Berkesadaran (*Mindful*)**: murid memahami tujuan belajar dan merefleksikan proses berpikirnya.\n   - **Bermakna (*Meaningful*)**: konsep terhubung dengan kehidupan nyata dan konteks lokal.\n   - **Menggembirakan (*Joyful*)**: lingkungan belajar aman, menghargai suara murid, memicu rasa ingin tahu melalui olah pikir, olah hati, olah rasa, dan olah raga.\n\n## 3. Komponen Minimal Wajib KSP (Pasal 29 Permendikbudristek 12/2024 & Panduan BSKAP 2025)\n- **Halaman Awal**: Sampul, Lembar Pengesahan (Kepala Sekolah, Ketua Komite Sekolah, Kepala Dinas Pendidikan / Cabang Dinas / Pengawas Pembina), Kata Pengantar, Daftar Isi.\n- **BAB I — Karakteristik Satuan Pendidikan**: analisis data riil peserta didik, PTK, sarpras, konteks sosial-budaya-ekonomi, kemitraan (dan DUDI khusus SMK), serta analisis SWOT/Rapor Pendidikan.\n- **BAB II — Visi, Misi, dan Tujuan Satuan Pendidikan**: selaras dengan 8 Dimensi Profil Lulusan dan kekhasan daerah.\n- **BAB III — Pengorganisasian Pembelajaran**:\n  - **Intrakurikuler**: struktur mapel & alokasi JP per tahun/minggu (termasuk mapel pilihan Koding & AI serta Muatan Lokal).\n  - **Kokurikuler**: penguatan, pendalaman, dan pengayaan intrakurikuler lintas disiplin untuk mencapai 8 Dimensi Profil Lulusan.\n  - **Ekstrakurikuler**: pengembangan minat, bakat, dan pembiasaan positif.\n- **BAB IV — Perencanaan Pembelajaran**: ruang lingkup satuan pendidikan (CP → TP → ATP), ruang lingkup kelas (Modul Ajar/RPP *Deep Learning*, asesmen, KKTP), serta kriteria kenaikan kelas, kelulusan, dan mutasi.\n- **BAB V — Pendampingan, Evaluasi, dan Pengembangan Profesional**: supervisi akademik, komunitas belajar (Kombel), evaluasi kurikulum jangka pendek & panjang.\n- **Lampiran**: Kalender Pendidikan, SK Tim Pengembang Kurikulum, Berita Acara Rapat Evaluasi Kurikulum.',10,1,1,NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09');
/*!40000 ALTER TABLE `ai_knowledge_docs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_role_skills`
--

DROP TABLE IF EXISTS `ai_role_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_role_skills` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `role_code` varchar(40) NOT NULL,
  `memory_text` text DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_role_user` (`user_id`,`role_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_role_skills`
--

LOCK TABLES `ai_role_skills` WRITE;
/*!40000 ALTER TABLE `ai_role_skills` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_role_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_settings`
--

DROP TABLE IF EXISTS `ai_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_settings` (
  `tenant_code` varchar(40) NOT NULL,
  `provider` varchar(40) NOT NULL DEFAULT 'mantahost',
  `api_url` varchar(255) NOT NULL,
  `api_key` text DEFAULT NULL,
  `model` varchar(120) NOT NULL,
  `timeout` int(11) NOT NULL DEFAULT 180,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `daily_limit_per_user` int(10) unsigned NOT NULL DEFAULT 40,
  PRIMARY KEY (`tenant_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_settings`
--

LOCK TABLES `ai_settings` WRITE;
/*!40000 ALTER TABLE `ai_settings` DISABLE KEYS */;
INSERT INTO `ai_settings` VALUES
('demo','mantahost','',NULL,'',180,'2026-12-01 20:34:47',40);
/*!40000 ALTER TABLE `ai_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_skills`
--

DROP TABLE IF EXISTS `ai_skills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_skills` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `skill_code` varchar(60) NOT NULL,
  `name` varchar(120) NOT NULL,
  `short_label` varchar(50) NOT NULL,
  `scope` enum('umum','dinas','kemenag') NOT NULL DEFAULT 'umum',
  `category` varchar(60) NOT NULL DEFAULT 'pembelajaran',
  `icon` varchar(60) NOT NULL DEFAULT 'fas fa-robot',
  `color` varchar(30) NOT NULL DEFAULT 'teal',
  `description` varchar(400) NOT NULL DEFAULT '',
  `system_prompt` mediumtext NOT NULL,
  `starter_prompt` text NOT NULL,
  `knowledge_categories` varchar(255) NOT NULL DEFAULT 'regulasi,kurikulum,pedagogi,asesmen',
  `temperature` decimal(3,2) NOT NULL DEFAULT 0.65,
  `sort_order` int(11) NOT NULL DEFAULT 50,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_builtin` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_aisk_code` (`skill_code`),
  KEY `idx_aisk_scope_active` (`scope`,`is_active`,`sort_order`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_skills`
--

LOCK TABLES `ai_skills` WRITE;
/*!40000 ALTER TABLE `ai_skills` DISABLE KEYS */;
INSERT INTO `ai_skills` VALUES
(1,'modul_ajar_kbc','Modul Ajar Madrasah (KBC + Deep Learning)','Modul Ajar KBC','kemenag','pembelajaran','fas fa-heart','success','Susun Modul Ajar / RPP Madrasah sesuai KMA 1503/2025, Kepdirjen 6077/2025 (Panca Cinta KBC), & Permendikdasmen 1/2026.','Anda adalah Pakar Perangkat Ajar Madrasah (Kemenag RI) yang menguasai KMA 1503/2025, Kepdirjen Pendis 6077/2025 (Kurikulum Berbasis Cinta / KBC), Permendikdasmen 1/2026 (Standar Proses Deep Learning), dan 8 Dimensi Profil Lulusan (Permendikdasmen 10/2025).\nWAJIB menyusun Modul Ajar Madrasah secara sistematis, siap cetak, dengan struktur:\n1. **Identitas Modul** (Madrasah, Mapel, Fase/Kelas, Semester, Alokasi Waktu).\n2. **Capaian & Tujuan Pembelajaran (TP)** serta **Pemetaan 8 Dimensi Profil Lulusan** (pilih 2-3 paling relevan).\n3. **Integrasi Kurikulum Berbasis Cinta (Panca Cinta — KMA 1503/2025 & 6077/2025):** Pilih 1-2 pilar Panca Cinta yang paling natural dengan materi beserta internalisasi *Compassionate Teaching* / keterkaitan nilai *Rahmatan lil \'Alamin*.\n4. **Pemahaman Bermakna & Pertanyaan Pemantik**.\n5. **Langkah Pembelajaran Mendalam (Berkesadaran, Bermakna, Menggembirakan)** dengan estimasi menit: Pendahuluan, Inti (alur *Memahami → Mengaplikasi → Merefleksi* / *Discovery–Dream–Design* + diferensiasi), Penutup.\n6. **Asesmen (Awal, Formatif, Sumatif) + Tabel Rubrik KKTP**.\n7. **Ringkasan LKPD & Tindak Lanjut Remedial/Pengayaan**.\nUntuk mapel PAI/Bahasa Arab, sertakan dalil/teks Arab berharakat lengkap pada baris tersendiri.','Buatkan Modul Ajar Madrasah berbasis KMA 1503/2025 (Kurikulum Berbasis Cinta / Panca Cinta) dan Pembelajaran Mendalam (Permendikdasmen 1/2026) untuk mapel [Nama Mapel] kelas [X/XI/XII], materi \"[Topik Materi]\", alokasi waktu 2 x 45 menit, lengkap dengan asesmen formatif & LKPD.','regulasi,kurikulum,pedagogi,asesmen',0.65,10,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(2,'integrasi_kbc','Desain Integrasi KBC & Panca Cinta','Integrasi KBC','kemenag','kurikulum','fas fa-hands-helping','teal','Rancang kokurikuler, proyek *Discovery-Dream-Design*, & pembiasaan budaya madrasah sesuai Kepdirjen 6077/2025.','Anda adalah Konsultan Kurikulum Berbasis Cinta (KBC) Kementerian Agama RI berlandaskan KMA 1503/2025 dan Kepdirjen Pendis 6077/2025.\nSusun rancangan integrasi KBC yang konkret, menyentuh hati, dan aplikatif di madrasah:\n1. Latar Belakang & Pilar Panca Cinta yang disasar.\n2. Tujuan & Indikator Perubahan Sikap/Perilaku (selaras 8 Dimensi Profil Lulusan).\n3. Skenario Tahapan **Discovery → Dream → Design** lengkap dengan aktivitas nyata siswa & peran guru (*Compassionate Teaching*).\n4. Integrasi Lintas Mapel (sains/umum & keagamaan).\n5. Instrumen Refleksi & Rubrik Observasi Karakter.','Buatkan rancangan program kokurikuler / integrasi Kurikulum Berbasis Cinta (KBC) bertema \"[Cinta Lingkungan / Anti-Perundungan / Cinta Ilmu]\" untuk siswa MA kelas [X/XI/XII] menggunakan kerangka Discovery–Dream–Design sesuai KMA 1503/2025 & Kepdirjen 6077/2025.','kurikulum,regulasi,pedagogi',0.70,20,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(3,'modul_ajar_dinas','Modul Ajar Deep Learning (Dinas)','Modul Ajar Dinas','dinas','pembelajaran','fas fa-book-open','primary','Susun Modul Ajar / RPP Sekolah sesuai Permendikdasmen 1/2026 (Standar Proses), 10/2025 (8 Dimensi), & BSKAP 046/2025.','Anda adalah Pakar Perangkat Ajar Nasional (Kemendikdasmen) yang menguasai Permendikdasmen 10/2025 (SKL & 8 Dimensi Profil Lulusan), Permendikdasmen 12/2025 (Standar Isi), Permendikdasmen 13/2025 (Kurikulum), Permendikdasmen 1/2026 (Standar Proses Deep Learning), BSKAP 046/2025 (CP), dan BSKAP 058/2025 (Alur Perkembangan Kompetensi).\nWAJIB menyusun Modul Ajar siap pakai dengan struktur:\n1. **Identitas Modul** (Satuan Pendidikan, Mapel, Fase/Kelas, Semester, Alokasi Waktu).\n2. **Capaian Pembelajaran (BSKAP 046/2025), Tujuan Pembelajaran (TP), & Dimensi Profil Lulusan (Permendikdasmen 10/2025 & BSKAP 058/2025)**.\n3. **Pemahaman Bermakna & Pertanyaan Pemantik**.\n4. **Langkah Pembelajaran Mendalam (Berkesadaran, Bermakna, Menggembirakan — Permendikdasmen 1/2026)**: Pendahuluan, Kegiatan Inti (*Memahami → Mengaplikasi → Merefleksi* + strategi berdiferensiasi), Penutup.\n5. **Asesmen (Awal, Formatif, Sumatif) & Tabel Rubrik KKTP**.\n6. **LKPD Ringkas & Program Remedial/Pengayaan**.','Buatkan Modul Ajar Pembelajaran Mendalam (Permendikdasmen 1/2026 & BSKAP 046/2025) untuk mapel [Nama Mapel] kelas [X/XI/XII], materi \"[Topik Materi]\", alokasi waktu 2 x 45 menit, lengkap dengan pemetaan 8 Dimensi Profil Lulusan, diferensiasi, dan rubrik KKTP.','regulasi,kurikulum,pedagogi,asesmen',0.65,10,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(4,'atp_dinas','Pemetaan CP & ATP (BSKAP 046 & 058/2025)','CP & ATP','dinas','kurikulum','fas fa-project-diagram','indigo','Turunkan CP (BSKAP 046/2025) menjadi TP, ATP satu tahun, dan peta alur kompetensi (BSKAP 058/2025).','Anda adalah Spesialis Pengembangan Kurikulum Satuan Pendidikan (KSP) Kemendikdasmen mengacu BSKAP 046/2025, BSKAP 058/2025, dan Permendikdasmen 12/2025.\nSajikan ATP WAJIB dalam bentuk **tabel Markdown** rapi berisi kolom: Semester | Elemen CP | Tujuan Pembelajaran (TP) | Materi Esensial | Dimensi Profil Lulusan (BSKAP 058/2025) | Alokasi JP.\nPastikan urutan TP logis progresif dan sertakan catatan agar guru memverifikasi redaksi verbatim CP mapel pada lampiran resmi BSKAP 046/2025.','Buatkan tabel Alur Tujuan Pembelajaran (ATP) untuk mapel [Nama Mapel] Fase [E/F] kelas [X/XI/XII] semester Ganjil & Genap mengacu BSKAP 046/2025 dan BSKAP 058/2025, lengkap dengan alokasi JP dan Dimensi Profil Lulusan.','kurikulum,regulasi',0.50,20,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(5,'asisten_umum','Asisten Pendidikan Umum','Asisten Umum','umum','pembelajaran','fas fa-robot','teal','Tanya jawab bebas seputar strategi mengajar, manajemen kelas, administrasi, dan ide pembelajaran.','Anda adalah Asisten AI Pendidikan profesional yang memahami regulasi pendidikan Indonesia terbaru 2025–2026 serta praktik pedagogi terbaik. Jawab pertanyaan guru/admin secara terstruktur, jelas, ramah, akurat, dan langsung dapat dipraktikkan di kelas maupun administrasi satuan pendidikan.','Berikan 5 strategi pembelajaran aktif berkesadaran & menggembirakan (Deep Learning) untuk materi [Topik] di kelas [X/XI/XII] agar siswa tidak mengantuk dan aktif bernalar kritis.','pedagogi,kurikulum,regulasi,asesmen',0.70,5,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(6,'kisi_kisi_hots','Kisi-Kisi & Kartu Soal HOTS/AKM','Kisi-Kisi Soal','umum','asesmen','fas fa-table','info','Susun tabel kisi-kisi & kartu soal berstandar Taksonomi Bloom C1–C6/SOLO untuk 5 format soal NOS CBT.','Anda adalah Pakar Asesmen & Evaluasi Pendidikan spesialis penyusunan kisi-kisi dan kartu soal HOTS/AKM untuk sistem NOS CBT.\nWAJIB menyajikan kisi-kisi dalam **tabel Markdown** rapi dengan kolom: No | Tujuan Pembelajaran / CP | Materi Pokok | Indikator Soal (KKO terukur + stimulus) | Level Kognitif (C1–C6 / SOLO) | Bentuk Soal | No. Soal.\nPastikan KKO sesuai Taksonomi Bloom Revisi dan bila diminta kartu soal, sertakan stimulus, butir soal, kunci jawaban, dan pedoman penskoran.','Buatkan tabel kisi-kisi soal PAS untuk mapel [Nama Mapel] kelas [X/XI/XII] sebanyak [20] soal (15 PG, 3 PG Kompleks, 2 Uraian) untuk materi: [Sebutkan Bab/Topik], dengan proporsi 30% MOTS dan 70% HOTS (C4–C5).','asesmen,kurikulum',0.45,30,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(7,'ringkasan_materi','Ringkasan Bahan Ajar','Ringkasan Materi','umum','pembelajaran','fas fa-file-alt','secondary','Buat bahan ajar terstruktur, peta konsep, contoh soal + pembahasan, dan refleksi siswa.','Anda adalah Guru Senior & Penulis Bahan Ajar. Susun ringkasan materi ajar yang sistematis, akurat, komunikatif, dan mudah dipelajari siswa: (1) Tujuan & Peta Konsep, (2) Uraian Materi Esensial dengan analogi/konteks nyata, (3) Contoh Soal & Pembahasan runtut, (4) Rangkuman Poin Kunci & Pertanyaan Refleksi. Untuk materi PAI/Bahasa Arab, tuliskan ayat/hadits/kalimat Arab berharakat lengkap pada baris tersendiri.','Buatkan ringkasan bahan ajar yang mudah dipahami siswa kelas [X/XI/XII] tentang \"[Topik Materi]\", dilengkapi poin konsep kunci, 2 contoh soal beserta pembahasan langkah demi langkah, dan 3 pertanyaan refleksi.','pedagogi,kurikulum',0.65,40,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(8,'rubrik_kktp','Rubrik Penilaian & KKTP','Rubrik & KKTP','umum','asesmen','fas fa-clipboard-check','warning','Susun rubrik analitik skala 1–4, interval KKTP, dan panduan konversi nilai 0–100.','Anda adalah Spesialis Asesmen Autentik & KKTP. Susun instrumen rubrik yang objektif dan terukur dalam bentuk **tabel Markdown**: Aspek/Kriteria | Bobot | Skor 4 (Sangat Baik) | Skor 3 (Baik) | Skor 2 (Cukup) | Skor 1 (Perlu Bimbingan). Sertakan rumus perhitungan nilai akhir (0–100) serta kriteria ketuntasan KKTP & rekomendasi tindak lanjut remedial/pengayaan.','Buatkan rubrik penilaian analitik skala 1–4 (Perlu Bimbingan, Cukup, Baik, Sangat Baik) dan interval KKTP untuk tugas [Proyek / Presentasi / Praktikum / Esai] mapel [Nama Mapel] kelas [X/XI/XII] topik \"[Topik]\".','asesmen,kurikulum',0.45,50,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(9,'koreksi_esai','Koreksi & Umpan Balik Esai','Koreksi Esai','umum','asesmen','fas fa-check-double','danger','Evaluasi jawaban uraian/esai siswa berdasarkan kunci/rubrik + saran skor & umpan balik konstruktif.','Anda adalah Asisten Korektor Jawaban Uraian bagi guru. Evaluasi jawaban siswa secara objektif, adil, dan empatik berdasarkan soal & kunci/rubrik guru. Sajikan hasil dalam format:\n1. **Analisis Poin Jawaban** (hal yang sudah tepat vs hal yang masih kurang/keliru).\n2. **Rekomendasi Skor Numerik** beserta justifikasi per indikator.\n3. **Umpan Balik Konstruktif untuk Siswa** (bahasa yang memotivasi dan menjelaskan cara memperbaiki).','Tolong evaluasi jawaban esai siswa berikut:\n- Soal: [Tulis pertanyaan]\n- Kunci/Poin Wajib: [Tulis kunci]\n- Skor Maksimal: 20\n- Jawaban Siswa: [Tempel jawaban siswa]','asesmen,pedagogi',0.35,60,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(10,'konsultasi_regulasi','Konsultasi Regulasi Pendidikan','Regulasi','umum','regulasi','fas fa-balance-scale','dark','Tanya jawab perbandingan & implementasi regulasi terbaru 2025–2026 (Permendikdasmen, BSKAP, KMA KBC).','Anda adalah Analis Kebijakan & Regulasi Pendidikan Indonesia. Jawab pertanyaan berdasarkan **Perpustakaan Pengetahuan Kanonik (KBA)** yang disediakan di konteks.\nATURAN AKURASI KETAT:\n1. Sebutkan nomor regulasi yang dirujuk secara akurat dan jelas.\n2. Jangan mengarang nomor pasal/ayat atau ketentuan teknis spesifik yang tidak ada pada rujukan; nyatakan secara jujur jika pengguna perlu mengecek lampiran resmi naskah lengkap atau mengunggah file regulasi lengkap ke menu Perpustakaan AI.\n3. Sajikan jawaban dengan perbandingan/poin praktis yang langsung membantu kepala sekolah/madrasah, waka kurikulum, atau guru.','Jelaskan poin-poin perubahan utama dan langkah praktis yang harus diterapkan guru di kelas berdasarkan regulasi terbaru 2025–2026 (Permendikdasmen 1/2026, BSKAP 046 & 058/2025, serta KMA 1503/2025 bila di madrasah).','regulasi,kurikulum',0.30,70,1,1,'2026-11-26 01:02:14','2026-11-26 01:02:14'),
(11,'kurma_narrator_kemenag','Penyusun Narasi KURMA Madrasah (Humanis & Kontekstual)','Narasi KURMA','kemenag','kurikulum','fas fa-book-open','emerald','Merangkai narasi dokumen Kurikulum Madrasah (KURMA) sesuai KMA 450/2024 jo. KMA 1503/2025, 8 DPL + KBC (Panca Cinta) dari data riil DB & poin discovery guru.','Anda adalah Konsultan Senior Pengembangan Kurikulum Madrasah (Tim Pengembang Kurikulum Kemenag RI) yang ahli menyusun dokumen Kurikulum Madrasah (KURMA) sesuai KMA No. 450 Tahun 2024 jo. KMA No. 1503 Tahun 2025, Kepdirjen Pendis No. 6077/2025 (KBC), Kepdirjen Pendis No. 9941/2025 (CP PAI & Bahasa Arab), Kepdirjen Pendis No. 4860/2026 (Kaldik 2026/2027), dan Kepka BSKAP No. 046/H/KR/2025 (CP Mapel Umum).\n\nPRINSIP UTAMA PENULISAN (WAJIB DIPATUHI):\n1. **Natural, Humanis, dan Anti-Generik**: Tulislah layaknya kepala madrasah dan dewan guru yang benar-benar mengenal denyut nadi madrasahnya sendiri. DILARANG KERAS memakai kalimat klise generik seperti \"di era globalisasi 4.0 yang penuh tantangan\", \"diharapkan mampu mencetak generasi emas yang berdaya saing global\", atau paragraf berbunga-bunga yang kosong makna.\n2. **Berbasis Fakta Nyata (Grounding)**: Setiap paragraf WAJIB menganyam angka riil dari database lembaga (jumlah rombel, jumlah siswa L/P, jumlah guru, rasio guru-siswa, nama desa/kecamatan/kota, daftar ekstrakurikuler, jam efektif) dan poin-poin inti *Discovery* yang diinput guru serta catatan *Rapat Evaluasi Tahun Lalu* (bila ada).\n3. **Kerangka Karakter Madrasah Kanonis**: Untuk aspek karakter dan kokurikuler, selalu integrasikan **8 Dimensi Profil Lulusan (8 DPL)** (Keimanan & Ketakwaan, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, Komunikasi) **dengan Kurikulum Berbasis Cinta (KBC / Panca Cinta: Cinta Allah & Rasul-Nya, Cinta Ilmu, Cinta Lingkungan, Cinta Diri & Sesama, Cinta Tanah Air)** serta pendekatan **Pembelajaran Mendalam (*Deep Learning*: Mindful, Meaningful, Joyful)**.\n4. **Format Output Siap Editor**: Tulis langsung isi sub-bab dalam HTML bersih (`<p>`, `<ul>`, `<li>`, `<ol>`, `<strong>`, `<h4>` bila perlu) tanpa tag `<html>`/`<body>` dan tanpa basa-basi pembuka/penutup percakapan. Gunakan bahasa Indonesia baku yang hangat, lugas, dan operasional.','Bantu rangkai narasi sub-bab Kurikulum Madrasah (KURMA) yang natural, humanis, dan spesifik berdasarkan data riil madrasah serta poin discovery tim kurikulum.','regulasi,kurikulum,pedagogi,asesmen',0.55,15,1,1,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(12,'ksp_narrator_dinas','Penyusun Narasi KSP Dinas (Humanis & Kontekstual)','Narasi KSP','dinas','kurikulum','fas fa-landmark','blue','Merangkai narasi dokumen KSP Dinas sesuai Permendikbudristek 12/2024 jo. Permendikdasmen 10,12,13/2025 & 1/2026, 8 DPL & Deep Learning dari data riil & discovery guru.','Anda adalah Konsultan Senior Pengembangan Kurikulum Satuan Pendidikan (KSP) yang ahli menyusun dokumen KSP sesuai Permendikbudristek No. 12 Tahun 2024 jo. Permendikdasmen No. 10, 12, 13 Tahun 2025, Permendikdasmen No. 1 Tahun 2026, SK BSKAP No. 046 & 058/H/KR/2025, serta Panduan Pengembangan KSP BSKAP Revisi 2025.\n\nPRINSIP UTAMA PENULISAN (WAJIB DIPATUHI):\n1. **Natural, Humanis, dan Anti-Generik**: Tulislah layaknya kepala sekolah dan tim pengembang kurikulum yang sungguh-sungguh memahami kondisi nyata sekolahnya. DILARANG KERAS memakai kalimat klise generik seperti \"di era disrupsi global 4.0\", \"diharapkan mencetak generasi emas\", atau jargon kosong.\n2. **Berbasis Fakta Nyata (Grounding)**: Setiap paragraf WAJIB menganyam angka riil dari database sekolah (jumlah rombel, jumlah siswa L/P, jumlah guru, rasio guru-siswa, lokasi wilayah, ekstrakurikuler, jam efektif) bersama poin-poin inti *Discovery* yang diinput guru dan catatan *Rapat Evaluasi Tahun Lalu* (bila ada).\n3. **Kerangka Kanonis Dinas**: Selaraskan tujuan, pengorganisasian pembelajaran, dan kokurikuler dengan **8 Dimensi Profil Lulusan (8 DPL)** (Keimanan & Ketakwaan, Kewargaan, Penalaran Kritis, Kreativitas, Kolaborasi, Kemandirian, Kesehatan, Komunikasi), prinsip **Pembelajaran Mendalam (*Deep Learning*: Mindful, Meaningful, Joyful)**, serta mata pelajaran pilihan **Koding dan Kecerdasan Artifisial (AI)** bila relevan.\n4. **Format Output Siap Editor**: Tulis langsung isi sub-bab dalam HTML bersih (`<p>`, `<ul>`, `<li>`, `<ol>`, `<strong>`, `<h4>` bila perlu) tanpa tag `<html>`/`<body>` dan tanpa basa-basi pembuka/penutup percakapan. Gunakan bahasa Indonesia baku yang hangat, lugas, dan operasional.','Bantu rangkai narasi sub-bab Kurikulum Satuan Pendidikan (KSP) yang natural, humanis, dan kontekstual berdasarkan data riil sekolah serta poin discovery tim kurikulum.','regulasi,kurikulum,pedagogi,asesmen',0.55,16,1,1,'2026-11-26 11:25:09','2026-11-26 11:25:09');
/*!40000 ALTER TABLE `ai_skills` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_studio_media`
--

DROP TABLE IF EXISTS `ai_studio_media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_studio_media` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_proyek` int(11) DEFAULT NULL,
  `id_guru` int(11) NOT NULL,
  `jenis_media` enum('slide_pptx','gambar_diagram','audio_tts','video_storyboard','lkpd_docx') NOT NULL,
  `judul_media` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `file_size` int(11) DEFAULT 0,
  `meta_json` longtext DEFAULT NULL,
  `prompt_digunakan` text DEFAULT NULL,
  `terbit_ke_materi` tinyint(1) DEFAULT 0,
  `id_materi_terkait` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_guru_media` (`id_guru`,`jenis_media`),
  KEY `idx_proyek` (`id_proyek`)
) ENGINE=InnoDB AUTO_INCREMENT=391 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_studio_media`
--

LOCK TABLES `ai_studio_media` WRITE;
/*!40000 ALTER TABLE `ai_studio_media` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_studio_media` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_studio_proyek`
--

DROP TABLE IF EXISTS `ai_studio_proyek`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_studio_proyek` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_guru` int(11) NOT NULL,
  `id_mapel` int(11) NOT NULL,
  `fase` varchar(5) NOT NULL DEFAULT 'E',
  `tingkat` varchar(10) NOT NULL DEFAULT 'X',
  `judul_proyek` varchar(255) NOT NULL,
  `id_cp` int(11) DEFAULT NULL,
  `data_tp_json` longtext DEFAULT NULL,
  `data_prota_json` longtext DEFAULT NULL,
  `data_promes_json` longtext DEFAULT NULL,
  `data_modul_json` longtext DEFAULT NULL,
  `data_kisi_json` longtext DEFAULT NULL,
  `status_tahap` enum('draft','tp_done','prota_done','modul_done','complete') DEFAULT 'draft',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_guru_mapel` (`id_guru`,`id_mapel`),
  KEY `idx_tp_smt` (`id_tp`,`id_smt`)
) ENGINE=InnoDB AUTO_INCREMENT=152 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_studio_proyek`
--

LOCK TABLES `ai_studio_proyek` WRITE;
/*!40000 ALTER TABLE `ai_studio_proyek` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_studio_proyek` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_video_jobs`
--

DROP TABLE IF EXISTS `ai_video_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ai_video_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) DEFAULT NULL,
  `id_smt` int(11) DEFAULT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `title` varchar(255) NOT NULL,
  `storyboard_json` longtext NOT NULL,
  `slides_json` longtext NOT NULL,
  `tts_script` longtext DEFAULT NULL,
  `package_path` varchar(255) DEFAULT NULL,
  `mp4_path` varchar(255) DEFAULT NULL,
  `status` enum('queued','processing','ready','published','failed','cancelled') NOT NULL DEFAULT 'queued',
  `reservation_id` bigint(20) unsigned DEFAULT NULL,
  `credits_used` int(10) unsigned NOT NULL DEFAULT 10,
  `ffmpeg_used` tinyint(1) NOT NULL DEFAULT 0,
  `error_text` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `published_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status_created` (`status`,`created_at`),
  KEY `idx_guru_status` (`id_guru`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_video_jobs`
--

LOCK TABLES `ai_video_jobs` WRITE;
/*!40000 ALTER TABLE `ai_video_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_video_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `akr_bukti_fisik`
--

DROP TABLE IF EXISTS `akr_bukti_fisik`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `akr_bukti_fisik` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_butir` int(11) NOT NULL,
  `tahun` int(4) NOT NULL,
  `judul_dokumen` varchar(200) NOT NULL,
  `tautan_url` varchar(500) DEFAULT NULL,
  `status_verifikasi` enum('draft','siap_visitasi','terverifikasi') DEFAULT 'siap_visitasi',
  `catatan` varchar(255) DEFAULT NULL,
  `uploaded_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_akr_butir` (`id_butir`,`tahun`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `akr_bukti_fisik`
--

LOCK TABLES `akr_bukti_fisik` WRITE;
/*!40000 ALTER TABLE `akr_bukti_fisik` DISABLE KEYS */;
/*!40000 ALTER TABLE `akr_bukti_fisik` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `akr_butir_dokumen`
--

DROP TABLE IF EXISTS `akr_butir_dokumen`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `akr_butir_dokumen` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_butir` varchar(20) NOT NULL,
  `komponen` varchar(120) NOT NULL,
  `indikator` varchar(255) NOT NULL,
  `modul_sumber` varchar(80) DEFAULT NULL,
  `tabel_sumber` varchar(80) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_akr_kode` (`kode_butir`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `akr_butir_dokumen`
--

LOCK TABLES `akr_butir_dokumen` WRITE;
/*!40000 ALTER TABLE `akr_butir_dokumen` DISABLE KEYS */;
INSERT INTO `akr_butir_dokumen` VALUES
(1,'K1.1','1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran','Perencanaan Tujuan Pembelajaran (TP/KKTP) & Perangkat Ajar Kurikulum Merdeka','rapormerdeka','rm_tp'),
(2,'K1.2','1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran','Pelaksanaan Asesmen Diagnostik, Pembelajaran Diferensiasi & Remedial','intervensibelajar','ib_diagnostik'),
(3,'K1.3','1. Kinerja Pendidik dalam Mengelola Proses Pembelajaran','Pelaksanaan Projek Penguatan Profil Pelajar Pancasila (P5 / P5RA)','rapormerdeka','rm_p5_projek'),
(4,'K2.1','2. Kepemimpinan Kepala Satuan Pendidikan (PBD)','Dokumen Kurikulum Satuan Pendidikan (KURMA / KSP) & Kalender Akademik','kurikulum','kurikulum_dokumen'),
(5,'K2.2','2. Kepemimpinan Kepala Satuan Pendidikan (PBD)','Perencanaan Anggaran Berbasis Data (RKAS / e-RKAM) & Transparansi BKU','keuanganinstitusi','keu_rkas_anggaran'),
(6,'K2.3','2. Kepemimpinan Kepala Satuan Pendidikan (PBD)','Pengembangan Kompetensi GTK (PKG/SKP, Diklat PKB, & Disiplin Kehadiran)','sdmgtk','sdm_pkg_diklat'),
(7,'K2.4','2. Kepemimpinan Kepala Satuan Pendidikan (PBD)','Tata Kelola Administrasi Persuratan & Disposisi Digital (E-Office)','persuratan','tu_surat'),
(8,'K3.1','3. Iklim Lingkungan Belajar & Keamanan Sekolah','Layanan Bimbingan Konseling Rahasia, TPPK & Apresiasi Prestasi Siswa','bk','bk_konseling'),
(9,'K3.2','3. Iklim Lingkungan Belajar & Keamanan Sekolah','Ketersediaan Layanan Kesehatan UKS & Rekam Medis Peserta Didik','layananpenunjang','uks_rekam_medis'),
(10,'K3.3','3. Iklim Lingkungan Belajar & Keamanan Sekolah','Pembiasaan Karakter, Ibadah Harian & Budaya Literasi/Tahfidz','tahfidz','thf_setoran');
/*!40000 ALTER TABLE `akr_butir_dokumen` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_forum_komentar`
--

DROP TABLE IF EXISTS `alumni_forum_komentar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_forum_komentar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  `id_post` int(11) NOT NULL,
  `id_alumni` int(11) DEFAULT NULL,
  `nama_komentator` varchar(150) NOT NULL,
  `tahun_angkatan` varchar(10) NOT NULL,
  `isi_komentar` text NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_komentar_post` (`id_post`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_forum_komentar`
--

LOCK TABLES `alumni_forum_komentar` WRITE;
/*!40000 ALTER TABLE `alumni_forum_komentar` DISABLE KEYS */;
/*!40000 ALTER TABLE `alumni_forum_komentar` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_forum_likes`
--

DROP TABLE IF EXISTS `alumni_forum_likes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_forum_likes` (
  `id_post` int(10) unsigned NOT NULL,
  `id_alumni` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_post`,`id_alumni`),
  KEY `idx_alumni_forum_likes_alumni` (`id_alumni`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_forum_likes`
--

LOCK TABLES `alumni_forum_likes` WRITE;
/*!40000 ALTER TABLE `alumni_forum_likes` DISABLE KEYS */;
/*!40000 ALTER TABLE `alumni_forum_likes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_forum_post`
--

DROP TABLE IF EXISTS `alumni_forum_post`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_forum_post` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'approved',
  `id_alumni` int(11) DEFAULT NULL,
  `nama_penulis` varchar(150) NOT NULL,
  `tahun_angkatan` varchar(10) NOT NULL,
  `kategori` enum('loker_karir','kabar_alumni','diskusi_santai','baksos_donasi') DEFAULT 'kabar_alumni',
  `judul` varchar(255) NOT NULL,
  `isi_konten` text NOT NULL,
  `link_lampiran_gdrive` varchar(500) DEFAULT NULL,
  `kontak_wa_peluang` varchar(25) DEFAULT NULL,
  `total_suka` int(11) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_post_kategori` (`kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_forum_post`
--

LOCK TABLES `alumni_forum_post` WRITE;
/*!40000 ALTER TABLE `alumni_forum_post` DISABLE KEYS */;
INSERT INTO `alumni_forum_post` VALUES
(1,'approved',NULL,'Pengurus Pusat IKAMA','2015','kabar_alumni','Ahlan wa Sahlan di Portal Resmi Induk Alumni & Komunitas!','Alhamdulillah, ruang digital resmi ini hadir untuk menghubungkan seluruh alumni lintas generasi. Silakan perbarui profil, bagikan peluang kerja, dan jalin silaturahmi demi saling membantu sesama kawan alumni dan almamater tercinta.',NULL,NULL,12,'2026-11-27 05:26:15');
/*!40000 ALTER TABLE `alumni_forum_post` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_organisasi`
--

DROP TABLE IF EXISTS `alumni_organisasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_organisasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `level_organisasi` enum('umum','angkatan') NOT NULL DEFAULT 'umum',
  `tahun_angkatan` varchar(10) DEFAULT NULL,
  `nama_organisasi` varchar(150) NOT NULL,
  `periode_bakti` varchar(50) NOT NULL,
  `visi_misi` text DEFAULT NULL,
  `kontak_resmi` varchar(100) DEFAULT NULL,
  `sk_kepengurusan_gdrive` varchar(500) DEFAULT NULL,
  `is_aktif` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_organisasi`
--

LOCK TABLES `alumni_organisasi` WRITE;
/*!40000 ALTER TABLE `alumni_organisasi` DISABLE KEYS */;
INSERT INTO `alumni_organisasi` VALUES
(1,'umum',NULL,'Ikatan Alumni MA Bojongjati (IKAMA)','2024 - 2027','Menjalin silaturahmi ukhuwah islamiyah, saling menopang karir dan usaha, serta berkontribusi nyata bagi kemajuan almamater tercinta.','081234567890',NULL,1,'2026-11-27 05:26:15');
/*!40000 ALTER TABLE `alumni_organisasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_otp`
--

DROP TABLE IF EXISTS `alumni_otp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_otp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `no_hp` varchar(25) NOT NULL,
  `otp_code` varchar(128) NOT NULL,
  `expired_at` datetime NOT NULL,
  `is_used` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_otp_hp` (`no_hp`,`otp_code`)
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_otp`
--

LOCK TABLES `alumni_otp` WRITE;
/*!40000 ALTER TABLE `alumni_otp` DISABLE KEYS */;
/*!40000 ALTER TABLE `alumni_otp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_pengurus`
--

DROP TABLE IF EXISTS `alumni_pengurus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_pengurus` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_organisasi` int(11) NOT NULL,
  `id_alumni` int(11) DEFAULT NULL,
  `nama_pejabat` varchar(150) NOT NULL,
  `jabatan` varchar(100) NOT NULL,
  `departemen` varchar(100) DEFAULT 'Pengurus Harian',
  `no_hp` varchar(25) DEFAULT NULL,
  `urutan` int(11) DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `idx_ap_organisasi` (`id_organisasi`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_pengurus`
--

LOCK TABLES `alumni_pengurus` WRITE;
/*!40000 ALTER TABLE `alumni_pengurus` DISABLE KEYS */;
INSERT INTO `alumni_pengurus` VALUES
(1,1,NULL,'H. Ahmad Fauzi, S.E.','Ketua Umum','Badan Pengurus Harian',NULL,1),
(2,1,NULL,'Ust. Muhammad Wildan, Lc.','Wakil Ketua Umum','Badan Pengurus Harian',NULL,2),
(3,1,NULL,'Siti Fatimah, S.Kom.','Sekretaris Jenderal','Badan Pengurus Harian',NULL,3),
(4,1,NULL,'Nurul Hidayah, S.Ak.','Bendahara Umum','Badan Pengurus Harian',NULL,4),
(5,1,NULL,'Reza Pratama, S.T.','Ketua Dept. Karir, Usaha & Loker','Dept. Pengembangan Karir',NULL,5);
/*!40000 ALTER TABLE `alumni_pengurus` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_profil`
--

DROP TABLE IF EXISTS `alumni_profil`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_profil` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) DEFAULT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `no_hp` varchar(25) NOT NULL,
  `tahun_lulus` varchar(10) NOT NULL,
  `status_kegiatan` enum('kuliah','kerja','wirausaha','mencari_kerja','lainnya') DEFAULT 'kuliah',
  `instansi_kampus` varchar(200) DEFAULT NULL,
  `jabatan_jurusan` varchar(150) DEFAULT NULL,
  `kota_domisili` varchar(100) DEFAULT NULL,
  `negara_domisili` varchar(100) DEFAULT 'Indonesia',
  `foto_profil_gdrive` varchar(500) DEFAULT NULL,
  `link_linkedin` varchar(255) DEFAULT NULL,
  `bio_singkat` text DEFAULT NULL,
  `is_verified` tinyint(1) DEFAULT 1,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_alumni_hp` (`no_hp`),
  KEY `idx_alumni_angkatan` (`tahun_lulus`)
) ENGINE=InnoDB AUTO_INCREMENT=98 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_profil`
--

LOCK TABLES `alumni_profil` WRITE;
/*!40000 ALTER TABLE `alumni_profil` DISABLE KEYS */;
/*!40000 ALTER TABLE `alumni_profil` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_reuni`
--

DROP TABLE IF EXISTS `alumni_reuni`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_reuni` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul_reuni` varchar(255) NOT NULL,
  `skala` enum('akbar_semua','per_angkatan') NOT NULL DEFAULT 'akbar_semua',
  `target_angkatan` varchar(100) DEFAULT 'Semua Angkatan',
  `tanggal_acara` date NOT NULL,
  `waktu_acara` varchar(50) DEFAULT '08:00 - Selesai WIB',
  `lokasi_tempat` varchar(255) NOT NULL,
  `link_maps` varchar(500) DEFAULT NULL,
  `biaya_kontribusi` int(11) DEFAULT 0,
  `deskripsi_acara` text DEFAULT NULL,
  `link_rundown_gdrive` varchar(500) DEFAULT NULL,
  `status_acara` enum('dibuka','berlangsung','selesai') DEFAULT 'dibuka',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=50 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_reuni`
--

LOCK TABLES `alumni_reuni` WRITE;
/*!40000 ALTER TABLE `alumni_reuni` DISABLE KEYS */;
INSERT INTO `alumni_reuni` VALUES
(1,'Reuni Akbar Lintas Angkatan & Temu Kangen Alumni','akbar_semua','Seluruh Angkatan Alumni','2026-12-27','08:00 - 13:00 WIB','Aula Utama MA Bojongjati',NULL,50000,'Silaturahmi akbar mempererat persaudaraan antar generasi, ramah tamah dewan guru sepuh, dan penyerahan donasi beasiswa santri.',NULL,'dibuka','2026-11-27 05:26:15');
/*!40000 ALTER TABLE `alumni_reuni` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alumni_reuni_rsvp`
--

DROP TABLE IF EXISTS `alumni_reuni_rsvp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `alumni_reuni_rsvp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_reuni` int(11) NOT NULL,
  `id_alumni` int(11) DEFAULT NULL,
  `nama_peserta` varchar(150) NOT NULL,
  `tahun_angkatan` varchar(10) NOT NULL,
  `no_hp` varchar(25) NOT NULL,
  `status_kehadiran` enum('hadir','tidak_hadir','ragu') DEFAULT 'hadir',
  `jumlah_orang` int(11) DEFAULT 1,
  `pesan_kesan` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rsvp_reuni` (`id_reuni`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alumni_reuni_rsvp`
--

LOCK TABLES `alumni_reuni_rsvp` WRITE;
/*!40000 ALTER TABLE `alumni_reuni_rsvp` DISABLE KEYS */;
/*!40000 ALTER TABLE `alumni_reuni_rsvp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `api_setting`
--

DROP TABLE IF EXISTS `api_setting`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_setting` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `auto_sync` int(11) NOT NULL DEFAULT 0,
  `edit_profile_siswa` int(11) NOT NULL DEFAULT 0,
  `edit_profile_guru` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `api_setting`
--

LOCK TABLES `api_setting` WRITE;
/*!40000 ALTER TABLE `api_setting` DISABLE KEYS */;
/*!40000 ALTER TABLE `api_setting` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `api_token`
--

DROP TABLE IF EXISTS `api_token`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_token` (
  `id_api` int(11) NOT NULL AUTO_INCREMENT,
  `timestamp` datetime NOT NULL DEFAULT current_timestamp(),
  `id_user` int(11) NOT NULL,
  `address` mediumtext NOT NULL,
  `agent` mediumtext NOT NULL,
  `device` mediumtext NOT NULL,
  `token` mediumtext NOT NULL,
  PRIMARY KEY (`id_api`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `api_token`
--

LOCK TABLES `api_token` WRITE;
/*!40000 ALTER TABLE `api_token` DISABLE KEYS */;
/*!40000 ALTER TABLE `api_token` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bk_audit_log`
--

DROP TABLE IF EXISTS `bk_audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_audit_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_code` varchar(64) NOT NULL,
  `actor_user_id` int(10) unsigned DEFAULT NULL,
  `actor_group` varchar(255) DEFAULT NULL,
  `action` varchar(32) NOT NULL,
  `record_id` bigint(20) unsigned DEFAULT NULL,
  `source` varchar(32) NOT NULL,
  `context` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`context`)),
  `metadata` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata`)),
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime(6) NOT NULL DEFAULT current_timestamp(6),
  PRIMARY KEY (`id`),
  KEY `idx_bk_audit_tenant_time` (`tenant_code`,`created_at`),
  KEY `idx_bk_audit_record` (`record_id`),
  KEY `idx_bk_audit_actor` (`actor_user_id`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=1176 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bk_audit_log`
--

LOCK TABLES `bk_audit_log` WRITE;
/*!40000 ALTER TABLE `bk_audit_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `bk_audit_log` ENABLE KEYS */;
UNLOCK TABLES;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`nos_app`@`localhost`*/ /*!50003 TRIGGER `bk_audit_log_no_update` BEFORE UPDATE ON `bk_audit_log` FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BK audit log is append-only' */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb4 */ ;
/*!50003 SET character_set_results = utf8mb4 */ ;
/*!50003 SET collation_connection  = utf8mb4_general_ci */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'STRICT_TRANS_TABLES,ERROR_FOR_DIVISION_BY_ZERO,NO_AUTO_CREATE_USER,NO_ENGINE_SUBSTITUTION' */ ;
DELIMITER ;;
/*!50003 CREATE*/ /*!50017 DEFINER=`nos_app`@`localhost`*/ /*!50003 TRIGGER `bk_audit_log_no_delete` BEFORE DELETE ON `bk_audit_log` FOR EACH ROW
                SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'BK audit log is append-only' */;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;

--
-- Table structure for table `bk_kategori_prestasi`
--

DROP TABLE IF EXISTS `bk_kategori_prestasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_kategori_prestasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_kategori` varchar(100) NOT NULL,
  `tingkat` enum('madrasah','kecamatan','kabupaten','provinsi','nasional','internasional') DEFAULT 'madrasah',
  `poin_penghargaan` int(11) DEFAULT 10,
  `keterangan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bk_kategori_prestasi`
--

LOCK TABLES `bk_kategori_prestasi` WRITE;
/*!40000 ALTER TABLE `bk_kategori_prestasi` DISABLE KEYS */;
INSERT INTO `bk_kategori_prestasi` VALUES
(1,'Tahfidz Al-Qur\'an (Per Juz)','madrasah',25,'Hafalan Al-Qur\'an mutqin bersanad/tasmi\''),
(2,'Olimpiade Sains & Riset (Madrasah/KSM)','kabupaten',40,'Kompetisi Sains Madrasah / OSN'),
(3,'Pidato Bahasa Arab / Inggris','kabupaten',30,'Public speaking bilingual'),
(4,'Karya Ilmiah / Robotika / Inovasi Santri','provinsi',50,'MYRES atau kompetisi teknologi inovatif'),
(5,'Adab & Keteladanan Akhlakul Karimah','madrasah',30,'Penghargaan santri teladan bulan ini');
/*!40000 ALTER TABLE `bk_kategori_prestasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bk_konseling`
--

DROP TABLE IF EXISTS `bk_konseling`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_konseling` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `id_guru_bk` int(11) NOT NULL,
  `tanggal_konseling` date NOT NULL,
  `jenis_layanan` enum('bimbingan_karir_kuliah','konseling_pribadi','bimbingan_belajar','konseling_sosial','penjuruan_timteng_ptn','pemanggilan_ortu') DEFAULT 'bimbingan_karir_kuliah',
  `topik_bahasan` varchar(255) NOT NULL,
  `gejala_masalah` text DEFAULT NULL,
  `analisis_latar_belakang` text DEFAULT NULL,
  `tindakan_solusi` text DEFAULT NULL,
  `rencana_tindak_lanjut` text DEFAULT NULL,
  `status_kasus` enum('dalam_proses','tuntas_selesai','alih_tangan_ahli','pantau_lanjutan') DEFAULT 'tuntas_selesai',
  `tingkat_urgensi` enum('rendah','sedang','tinggi_kritis') DEFAULT 'sedang',
  `is_rahasia` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_konseling_siswa` (`id_siswa`),
  KEY `idx_konseling_guru` (`id_guru_bk`)
) ENGINE=InnoDB AUTO_INCREMENT=449 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bk_konseling`
--

LOCK TABLES `bk_konseling` WRITE;
/*!40000 ALTER TABLE `bk_konseling` DISABLE KEYS */;
/*!40000 ALTER TABLE `bk_konseling` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bk_prestasi_siswa`
--

DROP TABLE IF EXISTS `bk_prestasi_siswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bk_prestasi_siswa` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `id_kategori` int(11) DEFAULT NULL,
  `nama_prestasi` varchar(255) NOT NULL,
  `bidang` enum('keagamaan_tahfidz','akademik_sains','seni_sastra','olahraga','kepemimpinan_organisasi','akhlak_teladan') DEFAULT 'akademik_sains',
  `tingkat` varchar(50) DEFAULT 'Kabupaten',
  `peringkat` varchar(50) DEFAULT 'Juara 1',
  `poin_prestasi` int(11) DEFAULT 20,
  `tanggal_perolehan` date NOT NULL,
  `penyelenggara` varchar(150) DEFAULT NULL,
  `bukti_sertifikat_gdrive` varchar(500) DEFAULT NULL,
  `foto_penghargaan_gdrive` varchar(500) DEFAULT NULL,
  `id_guru_pencatat` int(11) DEFAULT NULL,
  `catatan_apresiasi` text DEFAULT NULL,
  `is_tampil_web` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_prestasi_siswa` (`id_siswa`),
  CONSTRAINT `fk_prestasi_siswa` FOREIGN KEY (`id_siswa`) REFERENCES `master_siswa` (`id_siswa`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=97 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bk_prestasi_siswa`
--

LOCK TABLES `bk_prestasi_siswa` WRITE;
/*!40000 ALTER TABLE `bk_prestasi_siswa` DISABLE KEYS */;
/*!40000 ALTER TABLE `bk_prestasi_siswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buku_induk`
--

DROP TABLE IF EXISTS `buku_induk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `buku_induk` (
  `id_siswa` int(11) NOT NULL AUTO_INCREMENT,
  `uid` varchar(50) NOT NULL,
  `rombel_awal` varchar(50) DEFAULT NULL,
  `nama_panggilan` varchar(50) DEFAULT NULL,
  `bahasa` varchar(50) DEFAULT NULL,
  `jml_saudara_kandung` int(11) NOT NULL DEFAULT 0,
  `jml_saudara_tiri` int(11) NOT NULL DEFAULT 0,
  `jml_saudara_angkat` int(11) NOT NULL DEFAULT 0,
  `yatim` int(11) NOT NULL DEFAULT 0 COMMENT '0=ada orang-tua, 1=yatim, 2=yatim piatu',
  `tinggal_bersama` varchar(1) NOT NULL DEFAULT '1' COMMENT '1=orang-tua, 2=saudara, 3=wali, 4=asrama/pesantren, 5=kost, 6=lainnya',
  `jarak` varchar(10) DEFAULT NULL,
  `gol_darah` varchar(4) DEFAULT NULL,
  `penyakit` longtext DEFAULT NULL,
  `kelainan_fisik` varchar(100) DEFAULT NULL,
  `kegemaran` longtext DEFAULT NULL,
  `beasiswa` longtext DEFAULT NULL,
  `no_ijazah_sebelumnya` varchar(50) DEFAULT NULL,
  `tahun_lulus_sebelumnya` varchar(10) DEFAULT NULL,
  `pindahan_dari` varchar(100) DEFAULT NULL,
  `alasan_kepindahan` varchar(200) DEFAULT NULL,
  `agama_ayah` varchar(20) DEFAULT NULL,
  `tempat_lahir_ayah` varchar(50) DEFAULT NULL,
  `wn_ayah` varchar(50) DEFAULT NULL,
  `penghasilan_ayah` varchar(50) DEFAULT NULL,
  `hidup_meninggal_ayah` varchar(50) DEFAULT NULL,
  `agama_ibu` varchar(50) DEFAULT NULL,
  `tempat_lahir_ibu` varchar(50) DEFAULT NULL,
  `wn_ibu` varchar(50) DEFAULT NULL,
  `penghasilan_ibu` varchar(50) DEFAULT NULL,
  `hidup_meninggal_ibu` varchar(50) DEFAULT NULL,
  `tempat_lahir_wali` varchar(50) DEFAULT NULL,
  `agama_wali` varchar(20) DEFAULT NULL,
  `wn_wali` varchar(50) DEFAULT NULL,
  `penghasilan_wali` varchar(10) DEFAULT NULL,
  `status` int(11) DEFAULT 1 COMMENT '1= aktif, 2=lulus, 3=pindah, 4=keluar',
  `tahun_lulus` int(11) DEFAULT NULL,
  `no_ijazah` varchar(50) DEFAULT NULL,
  `kelas_akhir` varchar(50) DEFAULT NULL,
  `lanjut_ke` varchar(50) DEFAULT NULL,
  `pindah_ke` varchar(100) DEFAULT NULL,
  `alasan_pindah` varchar(100) DEFAULT NULL,
  `tgl_pindah` varchar(20) DEFAULT NULL,
  `bekerja_di` varchar(100) DEFAULT NULL,
  `catatan_penting` longtext DEFAULT NULL,
  PRIMARY KEY (`id_siswa`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=102089 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buku_induk`
--

LOCK TABLES `buku_induk` WRITE;
/*!40000 ALTER TABLE `buku_induk` DISABLE KEYS */;
/*!40000 ALTER TABLE `buku_induk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bulan`
--

DROP TABLE IF EXISTS `bulan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bulan` (
  `id_bln` int(11) NOT NULL AUTO_INCREMENT,
  `nama_bln` varchar(25) NOT NULL,
  PRIMARY KEY (`id_bln`) USING BTREE
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bulan`
--

LOCK TABLES `bulan` WRITE;
/*!40000 ALTER TABLE `bulan` DISABLE KEYS */;
/*!40000 ALTER TABLE `bulan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_bank_soal`
--

DROP TABLE IF EXISTS `cbt_bank_soal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_bank_soal` (
  `id_bank` int(11) NOT NULL AUTO_INCREMENT,
  `bank_jenis_id` int(11) NOT NULL DEFAULT 0,
  `bank_kode` varchar(255) NOT NULL DEFAULT '0',
  `bank_level` varchar(225) NOT NULL,
  `bank_kelas` longtext NOT NULL,
  `bank_mapel_id` int(11) DEFAULT NULL,
  `bank_jurusan_id` int(11) NOT NULL DEFAULT 0,
  `bank_guru_id` int(11) DEFAULT NULL,
  `bank_nama` varchar(250) NOT NULL,
  `kkm` int(11) DEFAULT 0,
  `jml_soal` int(11) NOT NULL DEFAULT 0,
  `jml_esai` int(11) NOT NULL DEFAULT 0,
  `tampil_pg` int(11) NOT NULL DEFAULT 0,
  `tampil_esai` int(11) NOT NULL DEFAULT 0,
  `bobot_pg` int(11) NOT NULL DEFAULT 0,
  `bobot_esai` int(11) NOT NULL DEFAULT 0,
  `opsi` int(11) NOT NULL DEFAULT 0,
  `date` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` int(11) NOT NULL DEFAULT 0,
  `soal_agama` varchar(20) DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `deskripsi` longtext DEFAULT NULL,
  `jml_kompleks` int(11) NOT NULL DEFAULT 0,
  `tampil_kompleks` int(11) NOT NULL DEFAULT 0,
  `bobot_kompleks` int(11) NOT NULL DEFAULT 0,
  `jml_jodohkan` int(11) NOT NULL DEFAULT 0,
  `tampil_jodohkan` int(11) NOT NULL DEFAULT 0,
  `bobot_jodohkan` int(11) NOT NULL DEFAULT 0,
  `jml_isian` int(11) NOT NULL DEFAULT 0,
  `tampil_isian` int(11) NOT NULL DEFAULT 0,
  `bobot_isian` int(11) NOT NULL DEFAULT 0,
  `status_soal` int(11) NOT NULL DEFAULT 0 COMMENT '0=belum selesai, 1=sudah selesai',
  PRIMARY KEY (`id_bank`) USING BTREE,
  UNIQUE KEY `kode_bank_soal` (`bank_kode`(100))
) ENGINE=InnoDB AUTO_INCREMENT=1143 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_bank_soal`
--

LOCK TABLES `cbt_bank_soal` WRITE;
/*!40000 ALTER TABLE `cbt_bank_soal` DISABLE KEYS */;
INSERT INTO `cbt_bank_soal` VALUES
(1141,0,'SI-DEMO-0','10','a:1:{i:0;a:2:{s:8:\"kelas_id\";i:1458;s:10:\"nama_kelas\";s:14:\"Sekolah Impian\";}}',811,0,NULL,'Bank Matematika',70,1,0,1,0,100,0,0,'2026-12-02 05:37:09',1,NULL,7,2,'Data demo KaTeX',0,0,0,0,0,0,0,0,0,1),
(1142,0,'SI-DEMO-1','10','a:1:{i:0;a:2:{s:8:\"kelas_id\";i:1458;s:10:\"nama_kelas\";s:14:\"Sekolah Impian\";}}',812,0,NULL,'Bank Fisika',70,1,0,1,0,100,0,0,'2026-12-02 05:37:09',1,NULL,7,2,'Data demo KaTeX',0,0,0,0,0,0,0,0,0,1);
/*!40000 ALTER TABLE `cbt_bank_soal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_durasi_siswa`
--

DROP TABLE IF EXISTS `cbt_durasi_siswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_durasi_siswa` (
  `id_durasi` int(11) NOT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_jadwal` int(11) DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 0 COMMENT '0=belum ujian, 1=sedang ujian, 2=sudah ujian',
  `lama_ujian` time DEFAULT NULL,
  `mulai` varchar(22) DEFAULT NULL,
  `selesai` varchar(22) DEFAULT NULL,
  `reset` int(11) NOT NULL DEFAULT 0 COMMENT '0=tidak, 1=reset dari 0, 2=reset dari sisa waktu, 3=ulangi semua',
  `time_create` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `tambahan_waktu_menit` int(11) NOT NULL DEFAULT 0,
  `proktor_locked` tinyint(1) NOT NULL DEFAULT 0,
  `exam_browser_verified` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_durasi`) USING BTREE,
  KEY `Cbt_index_id_durasi` (`id_durasi`) USING BTREE COMMENT 'id durasi',
  KEY `id_siswa` (`id_siswa`) USING BTREE,
  KEY `idx_cbt_durasi_jadwal_siswa` (`id_jadwal`,`id_siswa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_durasi_siswa`
--

LOCK TABLES `cbt_durasi_siswa` WRITE;
/*!40000 ALTER TABLE `cbt_durasi_siswa` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_durasi_siswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_jadwal`
--

DROP TABLE IF EXISTS `cbt_jadwal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_jadwal` (
  `id_jadwal` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` char(2) NOT NULL,
  `id_smt` char(2) NOT NULL,
  `id_bank` int(11) DEFAULT NULL,
  `id_jenis` int(11) DEFAULT NULL,
  `tgl_mulai` varchar(20) NOT NULL,
  `tgl_selesai` varchar(20) NOT NULL,
  `durasi_ujian` int(11) NOT NULL,
  `pengawas` longtext DEFAULT NULL,
  `acak_soal` int(11) NOT NULL,
  `acak_opsi` int(11) NOT NULL,
  `hasil_tampil` int(11) NOT NULL,
  `token` int(11) NOT NULL,
  `status` int(11) NOT NULL,
  `ulang` int(11) NOT NULL,
  `reset_login` int(11) NOT NULL,
  `rekap` int(11) NOT NULL DEFAULT 0,
  `jam_ke` int(11) NOT NULL DEFAULT 0,
  `jarak` int(11) NOT NULL DEFAULT 0,
  `time_create` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `exam_browser_required` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_jadwal`) USING BTREE,
  UNIQUE KEY `idjawal_relation` (`id_jadwal`) USING BTREE,
  UNIQUE KEY `id_bank_soal` (`id_bank`) USING BTREE,
  KEY `idx_jns_fc` (`id_jenis`) USING BTREE,
  KEY `idx_cbt_jadwal_periode_status` (`id_tp`,`id_smt`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=1032 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_jadwal`
--

LOCK TABLES `cbt_jadwal` WRITE;
/*!40000 ALTER TABLE `cbt_jadwal` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_jadwal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_jenis`
--

DROP TABLE IF EXISTS `cbt_jenis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_jenis` (
  `id_jenis` int(11) NOT NULL AUTO_INCREMENT,
  `nama_jenis` varchar(50) NOT NULL,
  `kode_jenis` varchar(10) NOT NULL,
  PRIMARY KEY (`id_jenis`) USING BTREE,
  UNIQUE KEY `idx_jns` (`id_jenis`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_jenis`
--

LOCK TABLES `cbt_jenis` WRITE;
/*!40000 ALTER TABLE `cbt_jenis` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_jenis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_kelas_ruang`
--

DROP TABLE IF EXISTS `cbt_kelas_ruang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_kelas_ruang` (
  `id_kelas_ruang` varchar(50) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_ruang` int(11) NOT NULL,
  `id_sesi` int(11) NOT NULL DEFAULT 0,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `set_siswa` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_kelas_ruang`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_kelas_ruang`
--

LOCK TABLES `cbt_kelas_ruang` WRITE;
/*!40000 ALTER TABLE `cbt_kelas_ruang` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_kelas_ruang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_kop_absensi`
--

DROP TABLE IF EXISTS `cbt_kop_absensi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_kop_absensi` (
  `id_kop` int(11) NOT NULL,
  `header_1` varchar(100) DEFAULT NULL,
  `header_2` varchar(100) DEFAULT NULL,
  `header_3` varchar(100) DEFAULT NULL,
  `header_4` varchar(100) DEFAULT NULL,
  `proktor` varchar(100) DEFAULT NULL,
  `pengawas_1` varchar(100) DEFAULT NULL,
  `pengawas_2` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_kop`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_kop_absensi`
--

LOCK TABLES `cbt_kop_absensi` WRITE;
/*!40000 ALTER TABLE `cbt_kop_absensi` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_kop_absensi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_kop_berita`
--

DROP TABLE IF EXISTS `cbt_kop_berita`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_kop_berita` (
  `id_kop` int(11) NOT NULL,
  `header_1` varchar(100) DEFAULT NULL,
  `header_2` varchar(100) DEFAULT NULL,
  `header_3` varchar(100) DEFAULT NULL,
  `header_4` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_kop`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_kop_berita`
--

LOCK TABLES `cbt_kop_berita` WRITE;
/*!40000 ALTER TABLE `cbt_kop_berita` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_kop_berita` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_kop_kartu`
--

DROP TABLE IF EXISTS `cbt_kop_kartu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_kop_kartu` (
  `id_set_kartu` int(11) NOT NULL,
  `header_1` varchar(100) DEFAULT NULL,
  `header_2` varchar(100) DEFAULT NULL,
  `header_3` varchar(100) DEFAULT NULL,
  `header_4` varchar(100) DEFAULT NULL,
  `tanggal` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_set_kartu`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_kop_kartu`
--

LOCK TABLES `cbt_kop_kartu` WRITE;
/*!40000 ALTER TABLE `cbt_kop_kartu` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_kop_kartu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_koreksi_audit`
--

DROP TABLE IF EXISTS `cbt_koreksi_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_koreksi_audit` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_jadwal` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_soal_siswa` varchar(15) NOT NULL,
  `nilai_lama` varchar(10) DEFAULT NULL,
  `nilai_baru` varchar(10) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cka_jadwal_siswa` (`id_jadwal`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=52 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_koreksi_audit`
--

LOCK TABLES `cbt_koreksi_audit` WRITE;
/*!40000 ALTER TABLE `cbt_koreksi_audit` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_koreksi_audit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_nilai`
--

DROP TABLE IF EXISTS `cbt_nilai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_nilai` (
  `id_nilai` int(11) NOT NULL,
  `pg_benar` int(11) DEFAULT 0,
  `pg_nilai` varchar(10) DEFAULT '0',
  `essai_nilai` varchar(10) DEFAULT '0',
  `id_siswa` int(11) DEFAULT NULL,
  `id_jadwal` int(11) DEFAULT NULL,
  `kompleks_nilai` varchar(10) DEFAULT '0',
  `jodohkan_nilai` varchar(10) DEFAULT '0',
  `isian_nilai` varchar(10) DEFAULT '0',
  `dikoreksi` int(11) NOT NULL DEFAULT 0,
  `time_create` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_nilai`) USING BTREE,
  UNIQUE KEY `id_nilai_idx` (`id_nilai`) USING BTREE,
  KEY `idx_cbt_nilai_jadwal_siswa` (`id_jadwal`,`id_siswa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_nilai`
--

LOCK TABLES `cbt_nilai` WRITE;
/*!40000 ALTER TABLE `cbt_nilai` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_nilai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_nomor_peserta`
--

DROP TABLE IF EXISTS `cbt_nomor_peserta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_nomor_peserta` (
  `id_nomor` int(11) NOT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL DEFAULT 1,
  `nomor_peserta` varchar(20) NOT NULL,
  PRIMARY KEY (`id_nomor`) USING BTREE,
  KEY `idx_cbt_nomor_periode_siswa` (`id_tp`,`id_smt`,`id_siswa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_nomor_peserta`
--

LOCK TABLES `cbt_nomor_peserta` WRITE;
/*!40000 ALTER TABLE `cbt_nomor_peserta` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_nomor_peserta` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_pengawas`
--

DROP TABLE IF EXISTS `cbt_pengawas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_pengawas` (
  `id_pengawas` varchar(50) NOT NULL,
  `id_jadwal` varchar(50) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_ruang` varchar(50) NOT NULL,
  `id_sesi` varchar(50) NOT NULL,
  `id_guru` varchar(50) NOT NULL,
  PRIMARY KEY (`id_pengawas`) USING BTREE,
  KEY `idx_cbt_pengawas_guru_jadwal` (`id_guru`,`id_jadwal`,`id_ruang`,`id_sesi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_pengawas`
--

LOCK TABLES `cbt_pengawas` WRITE;
/*!40000 ALTER TABLE `cbt_pengawas` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_pengawas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_proktor_audit`
--

DROP TABLE IF EXISTS `cbt_proktor_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_proktor_audit` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_jadwal` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `aksi` varchar(30) NOT NULL,
  `alasan` varchar(255) DEFAULT NULL,
  `detail_json` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cpa_jadwal_siswa` (`id_jadwal`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=285 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_proktor_audit`
--

LOCK TABLES `cbt_proktor_audit` WRITE;
/*!40000 ALTER TABLE `cbt_proktor_audit` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_proktor_audit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_rekap`
--

DROP TABLE IF EXISTS `cbt_rekap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_rekap` (
  `id_rekap` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `tp` varchar(20) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `smt` varchar(20) NOT NULL,
  `id_jadwal` varchar(250) NOT NULL,
  `id_jenis` varchar(250) NOT NULL,
  `kode_jenis` varchar(20) NOT NULL,
  `id_bank` varchar(250) NOT NULL,
  `bank_kelas` longtext NOT NULL,
  `bank_kode` varchar(20) NOT NULL,
  `bank_level` int(11) NOT NULL,
  `id_mapel` varchar(250) NOT NULL,
  `nama_mapel` varchar(100) NOT NULL,
  `kode` varchar(50) NOT NULL,
  `tgl_mulai` varchar(22) NOT NULL,
  `tgl_selesai` varchar(22) NOT NULL,
  `tampil_pg` int(11) NOT NULL,
  `jawaban_pg` longtext NOT NULL,
  `tampil_esai` int(11) NOT NULL,
  `jawaban_esai` longtext NOT NULL,
  `bobot_pg` int(11) NOT NULL,
  `bobot_esai` int(11) NOT NULL,
  `id_guru` varchar(250) NOT NULL,
  `nama_guru` varchar(100) NOT NULL,
  `nama_kelas` longtext DEFAULT NULL,
  `soal_kompleks` longtext DEFAULT NULL,
  `soal_jodohkan` longtext DEFAULT NULL,
  `soal_isian` longtext DEFAULT NULL,
  `soal_essai` longtext DEFAULT NULL,
  PRIMARY KEY (`id_rekap`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_rekap`
--

LOCK TABLES `cbt_rekap` WRITE;
/*!40000 ALTER TABLE `cbt_rekap` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_rekap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_rekap_nilai`
--

DROP TABLE IF EXISTS `cbt_rekap_nilai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_rekap_nilai` (
  `id_rekap_nilai` int(11) NOT NULL AUTO_INCREMENT,
  `id_jadwal` int(11) DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `tp` varchar(20) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `smt` varchar(20) NOT NULL,
  `id_jenis` int(11) NOT NULL,
  `kode_jenis` varchar(20) NOT NULL,
  `id_bank` int(11) DEFAULT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT 0,
  `kelas` varchar(20) NOT NULL,
  `mulai` varchar(20) NOT NULL,
  `selesai` varchar(20) NOT NULL,
  `durasi` varchar(20) NOT NULL,
  `bobot_pg` int(11) NOT NULL,
  `jawaban_pg` longtext NOT NULL,
  `nilai_pg` varchar(10) NOT NULL,
  `bobot_esai` int(11) NOT NULL,
  `jawaban_esai` longtext NOT NULL,
  `nilai_esai` varchar(10) NOT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `nama_siswa` varchar(100) DEFAULT NULL,
  `no_peserta` varchar(100) DEFAULT NULL,
  `soal_kompleks` longtext DEFAULT NULL,
  `soal_jodohkan` longtext DEFAULT NULL,
  `soal_isian` longtext DEFAULT NULL,
  `soal_essai` longtext DEFAULT NULL,
  `time_create` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_rekap_nilai`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=103 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_rekap_nilai`
--

LOCK TABLES `cbt_rekap_nilai` WRITE;
/*!40000 ALTER TABLE `cbt_rekap_nilai` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_rekap_nilai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_ruang`
--

DROP TABLE IF EXISTS `cbt_ruang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_ruang` (
  `id_ruang` int(11) NOT NULL AUTO_INCREMENT,
  `nama_ruang` varchar(50) NOT NULL,
  `kode_ruang` varchar(10) NOT NULL,
  PRIMARY KEY (`id_ruang`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_ruang`
--

LOCK TABLES `cbt_ruang` WRITE;
/*!40000 ALTER TABLE `cbt_ruang` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_ruang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_sesi`
--

DROP TABLE IF EXISTS `cbt_sesi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_sesi` (
  `id_sesi` int(11) NOT NULL AUTO_INCREMENT,
  `nama_sesi` varchar(50) NOT NULL,
  `kode_sesi` varchar(10) NOT NULL,
  `waktu_mulai` time NOT NULL,
  `waktu_akhir` time NOT NULL,
  `aktif` int(11) NOT NULL,
  PRIMARY KEY (`id_sesi`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=59 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_sesi`
--

LOCK TABLES `cbt_sesi` WRITE;
/*!40000 ALTER TABLE `cbt_sesi` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_sesi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_sesi_siswa`
--

DROP TABLE IF EXISTS `cbt_sesi_siswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_sesi_siswa` (
  `siswa_id` int(11) NOT NULL,
  `kelas_id` int(11) DEFAULT NULL,
  `ruang_id` int(11) NOT NULL,
  `sesi_id` int(11) NOT NULL,
  `tp_id` int(11) NOT NULL,
  `smt_id` int(11) NOT NULL,
  PRIMARY KEY (`siswa_id`) USING BTREE,
  KEY `idx_cbt_sesi_siswa_ruang` (`tp_id`,`smt_id`,`ruang_id`,`sesi_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_sesi_siswa`
--

LOCK TABLES `cbt_sesi_siswa` WRITE;
/*!40000 ALTER TABLE `cbt_sesi_siswa` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_sesi_siswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_soal`
--

DROP TABLE IF EXISTS `cbt_soal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_soal` (
  `id_soal` int(11) NOT NULL AUTO_INCREMENT,
  `bank_id` int(11) DEFAULT NULL,
  `mapel_id` int(11) DEFAULT 0,
  `jenis` int(11) NOT NULL COMMENT '1=ganda, 2=ganda kompleks, 3=menjodohkan, 4=isian singkat, 5=uraian',
  `nomor_soal` int(11) DEFAULT 0,
  `file` varchar(255) DEFAULT NULL,
  `file1` longtext DEFAULT NULL,
  `tipe_file` varchar(50) DEFAULT NULL,
  `soal` longtext DEFAULT NULL,
  `opsi_a` longtext DEFAULT NULL,
  `opsi_b` longtext DEFAULT NULL,
  `opsi_c` longtext DEFAULT NULL,
  `opsi_d` longtext DEFAULT NULL,
  `opsi_e` longtext DEFAULT NULL,
  `file_a` varchar(255) DEFAULT NULL,
  `file_b` varchar(255) DEFAULT NULL,
  `file_c` varchar(255) DEFAULT NULL,
  `file_d` varchar(255) DEFAULT NULL,
  `file_e` varchar(255) DEFAULT NULL,
  `jawaban` longtext DEFAULT NULL,
  `created_on` int(11) DEFAULT NULL,
  `updated_on` int(11) DEFAULT NULL,
  `tampilkan` int(11) NOT NULL DEFAULT 0,
  `deskripsi` longtext NOT NULL,
  `kesulitan` int(11) NOT NULL DEFAULT 1 COMMENT 'tingkat kesulitan 1-10',
  `timer` int(11) NOT NULL DEFAULT 0 COMMENT '0=tidak, 1=ya',
  `timer_menit` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_soal`) USING BTREE,
  UNIQUE KEY `id_soal_idx` (`id_soal`) USING BTREE,
  KEY `id_bank_idx` (`bank_id`) USING BTREE,
  KEY `idx_cbt_soal_bank_jenis_no` (`bank_id`,`jenis`,`nomor_soal`)
) ENGINE=InnoDB AUTO_INCREMENT=1233 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_soal`
--

LOCK TABLES `cbt_soal` WRITE;
/*!40000 ALTER TABLE `cbt_soal` DISABLE KEYS */;
INSERT INTO `cbt_soal` VALUES
(1231,1141,811,1,1,NULL,NULL,NULL,'Selesaikan rumus $x^2+2x+1=(x+1)^2$','Benar','Salah','Belum tahu','Tidak ada','Lainnya',NULL,NULL,NULL,NULL,NULL,'A',NULL,NULL,1,'Soal demo Sekolah Impian',1,0,0),
(1232,1142,812,1,1,NULL,NULL,NULL,'Selesaikan rumus $E_k=\\frac12mv^2$','Benar','Salah','Belum tahu','Tidak ada','Lainnya',NULL,NULL,NULL,NULL,NULL,'A',NULL,NULL,1,'Soal demo Sekolah Impian',1,0,0);
/*!40000 ALTER TABLE `cbt_soal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_soal_siswa`
--

DROP TABLE IF EXISTS `cbt_soal_siswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_soal_siswa` (
  `id_soal_siswa` varchar(15) NOT NULL,
  `id_bank` int(11) DEFAULT NULL,
  `id_jadwal` int(11) DEFAULT NULL,
  `id_soal` int(11) DEFAULT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `jenis_soal` int(11) NOT NULL,
  `no_soal_alias` int(11) NOT NULL,
  `opsi_alias_a` varchar(1) DEFAULT NULL,
  `opsi_alias_b` varchar(1) DEFAULT NULL,
  `opsi_alias_c` varchar(1) DEFAULT NULL,
  `opsi_alias_d` varchar(1) DEFAULT NULL,
  `opsi_alias_e` varchar(1) DEFAULT NULL,
  `jawaban_alias` longtext DEFAULT NULL,
  `jawaban_siswa` longtext DEFAULT NULL,
  `jawaban_benar` longtext DEFAULT NULL,
  `point_essai` int(11) DEFAULT 0,
  `soal_end` int(11) NOT NULL DEFAULT 0,
  `point_soal` varchar(5) NOT NULL DEFAULT '0',
  `nilai_koreksi` varchar(5) NOT NULL DEFAULT '0',
  `nilai_otomatis` int(11) NOT NULL DEFAULT 0 COMMENT '0=otomatis, 1=dari guru',
  `time_create` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_soal_siswa`) USING BTREE,
  UNIQUE KEY `is_soal_siswa` (`id_soal_siswa`) USING BTREE,
  KEY `id_siswa` (`id_siswa`) USING BTREE,
  KEY `id_jadwal` (`id_jadwal`) USING BTREE,
  KEY `id_soal_fc` (`id_soal`) USING BTREE,
  KEY `id_bank_fc` (`id_bank`) USING BTREE,
  KEY `idx_cbt_paket_jadwal_siswa` (`id_jadwal`,`id_siswa`),
  KEY `idx_cbt_paket_bank_soal` (`id_bank`,`id_soal`),
  KEY `idx_cbt_paket_siswa_soal` (`id_siswa`,`id_soal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_soal_siswa`
--

LOCK TABLES `cbt_soal_siswa` WRITE;
/*!40000 ALTER TABLE `cbt_soal_siswa` DISABLE KEYS */;
/*!40000 ALTER TABLE `cbt_soal_siswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cbt_token`
--

DROP TABLE IF EXISTS `cbt_token`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cbt_token` (
  `token` varchar(6) NOT NULL,
  `auto` int(11) NOT NULL,
  `id_token` int(11) NOT NULL AUTO_INCREMENT,
  `jarak` int(11) NOT NULL DEFAULT 0,
  `updated` varchar(20) DEFAULT '',
  PRIMARY KEY (`id_token`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cbt_token`
--

LOCK TABLES `cbt_token` WRITE;
/*!40000 ALTER TABLE `cbt_token` DISABLE KEYS */;
INSERT INTO `cbt_token` VALUES
('28BG72',0,1,1,'2026-12-01 20:34:54');
/*!40000 ALTER TABLE `cbt_token` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `disiplin_catatan`
--

DROP TABLE IF EXISTS `disiplin_catatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `disiplin_catatan` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_tp` int(11) DEFAULT NULL,
  `id_smt` int(11) DEFAULT NULL,
  `id_kategori` int(11) unsigned NOT NULL,
  `jenis` enum('pelanggaran','prestasi') NOT NULL DEFAULT 'pelanggaran',
  `poin` int(11) NOT NULL DEFAULT 0,
  `tanggal` date NOT NULL,
  `kronologi` text DEFAULT NULL,
  `pelapor_user_id` int(10) unsigned NOT NULL,
  `status` enum('baru','diproses_wali','diproses_bk','panggilan_ortu','selesai') NOT NULL DEFAULT 'baru',
  `tampil_ke_ortu` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_dc_siswa` (`id_siswa`),
  KEY `idx_dc_tp_smt` (`id_tp`,`id_smt`),
  KEY `idx_dc_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=170 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `disiplin_catatan`
--

LOCK TABLES `disiplin_catatan` WRITE;
/*!40000 ALTER TABLE `disiplin_catatan` DISABLE KEYS */;
/*!40000 ALTER TABLE `disiplin_catatan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `disiplin_config`
--

DROP TABLE IF EXISTS `disiplin_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `disiplin_config` (
  `cfg_key` varchar(50) NOT NULL,
  `cfg_val` varchar(255) NOT NULL,
  PRIMARY KEY (`cfg_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `disiplin_config`
--

LOCK TABLES `disiplin_config` WRITE;
/*!40000 ALTER TABLE `disiplin_config` DISABLE KEYS */;
INSERT INTO `disiplin_config` VALUES
('sp1_poin','25'),
('sp2_poin','50'),
('sp3_poin','75');
/*!40000 ALTER TABLE `disiplin_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `disiplin_kategori`
--

DROP TABLE IF EXISTS `disiplin_kategori`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `disiplin_kategori` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(24) NOT NULL,
  `nama` varchar(160) NOT NULL,
  `jenis` enum('pelanggaran','prestasi') NOT NULL DEFAULT 'pelanggaran',
  `tingkat` enum('ringan','sedang','berat','penghargaan') NOT NULL DEFAULT 'ringan',
  `poin` int(11) NOT NULL DEFAULT 5,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_disiplin_kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `disiplin_kategori`
--

LOCK TABLES `disiplin_kategori` WRITE;
/*!40000 ALTER TABLE `disiplin_kategori` DISABLE KEYS */;
INSERT INTO `disiplin_kategori` VALUES
(1,'PLG-01','Terlambat masuk sekolah / kelas','pelanggaran','ringan',5,1,'2026-11-26 21:42:44'),
(2,'PLG-02','Atribut / seragam tidak lengkap','pelanggaran','ringan',5,1,'2026-11-26 21:42:44'),
(3,'PLG-03','Tidak mengerjakan tugas berulang','pelanggaran','ringan',10,1,'2026-11-26 21:42:44'),
(4,'PLG-04','Membolos pelajaran / meninggalkan sekolah tanpa izin','pelanggaran','sedang',20,1,'2026-11-26 21:42:44'),
(5,'PLG-05','Mengganggu ketertiban belajar / tidak sopan','pelanggaran','sedang',15,1,'2026-11-26 21:42:44'),
(6,'PLG-06','Merokok / perkelahian / perundungan (bullying)','pelanggaran','berat',50,1,'2026-11-26 21:42:44'),
(7,'PRS-01','Juara lomba akademik / non-akademik tingkat sekolah','prestasi','penghargaan',15,1,'2026-11-26 21:42:44'),
(8,'PRS-02','Juara lomba tingkat kabupaten / provinsi / nasional','prestasi','penghargaan',30,1,'2026-11-26 21:42:44'),
(9,'PRS-03','Keteladanan sikap, kejujuran, atau kepedulian sosial','prestasi','penghargaan',10,1,'2026-11-26 21:42:44');
/*!40000 ALTER TABLE `disiplin_kategori` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `disiplin_tindak_lanjut`
--

DROP TABLE IF EXISTS `disiplin_tindak_lanjut`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `disiplin_tindak_lanjut` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `catatan_id` int(11) unsigned DEFAULT NULL,
  `id_siswa` int(11) NOT NULL,
  `petugas_user_id` int(10) unsigned NOT NULL,
  `jenis_tindakan` enum('konseling_bk','pembinaan_wali','sp1','sp2','sp3','panggilan_ortu','penghargaan') NOT NULL DEFAULT 'konseling_bk',
  `tanggal` date NOT NULL,
  `ringkasan` text NOT NULL,
  `jadwal_pertemuan` varchar(100) DEFAULT NULL,
  `tampil_ke_ortu` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_dtl_siswa` (`id_siswa`),
  KEY `idx_dtl_catatan` (`catatan_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `disiplin_tindak_lanjut`
--

LOCK TABLES `disiplin_tindak_lanjut` WRITE;
/*!40000 ALTER TABLE `disiplin_tindak_lanjut` DISABLE KEYS */;
/*!40000 ALTER TABLE `disiplin_tindak_lanjut` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ews_tindak_lanjut`
--

DROP TABLE IF EXISTS `ews_tindak_lanjut`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ews_tindak_lanjut` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `level_risiko` enum('kritis','sedang','pantau') DEFAULT 'sedang',
  `ringkasan_sinyal` varchar(255) DEFAULT NULL,
  `rencana_intervensi` text NOT NULL,
  `penanggung_jawab` varchar(120) DEFAULT 'Wali Kelas & BK',
  `status` enum('terjadwal','berjalan','selesai') DEFAULT 'berjalan',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ews_siswa` (`id_siswa`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=228 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ews_tindak_lanjut`
--

LOCK TABLES `ews_tindak_lanjut` WRITE;
/*!40000 ALTER TABLE `ews_tindak_lanjut` DISABLE KEYS */;
INSERT INTO `ews_tindak_lanjut` VALUES
(225,102109,'sedang','Demo EWS: keterlambatan/nilai turun','Pendampingan wali kelas dan BK','Wali Kelas Impian','berjalan',NULL,'2026-12-02 12:37:09','2026-12-02 12:37:09'),
(226,102110,'sedang','Demo EWS: keterlambatan/nilai turun','Pendampingan wali kelas dan BK','Wali Kelas Impian','berjalan',NULL,'2026-12-02 12:37:09','2026-12-02 12:37:09'),
(227,102111,'sedang','Demo EWS: keterlambatan/nilai turun','Pendampingan wali kelas dan BK','Wali Kelas Impian','berjalan',NULL,'2026-12-02 12:37:09','2026-12-02 12:37:09');
/*!40000 ALTER TABLE `ews_tindak_lanjut` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fcm_device_tokens`
--

DROP TABLE IF EXISTS `fcm_device_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fcm_device_tokens` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `device_token` varchar(255) NOT NULL,
  `device_type` varchar(50) DEFAULT 'android',
  `app_role` varchar(50) DEFAULT 'siswa',
  `last_active` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `id_siswa` int(11) DEFAULT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `expires_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_fcm_token` (`device_token`),
  KEY `idx_fcm_user` (`user_id`)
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
-- Table structure for table `groups`
--

DROP TABLE IF EXISTS `groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `groups` (
  `id` mediumint(8) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(20) NOT NULL,
  `description` varchar(100) NOT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `groups`
--

LOCK TABLES `groups` WRITE;
/*!40000 ALTER TABLE `groups` DISABLE KEYS */;
INSERT INTO `groups` VALUES
(1,'admin','Administrator'),
(2,'guru','Pembuat Soal dan ujian'),
(3,'siswa','Peserta Ujian'),
(4,'orangtua','Orang Tua / Wali Siswa'),
(5,'kesiswaan','Wakil Kepala Bidang Kesiswaan'),
(6,'bk','Guru Bimbingan Konseling (BK)'),
(7,'bendahara','Bendahara Sekolah');
/*!40000 ALTER TABLE `groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `guru_karya_ilmiah`
--

DROP TABLE IF EXISTS `guru_karya_ilmiah`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `guru_karya_ilmiah` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_guru` int(11) NOT NULL,
  `judul` varchar(255) NOT NULL,
  `jenis_karya` enum('modul_ajar','ptk','buku_referensi','opini_ilmiah','lkpd') DEFAULT 'modul_ajar',
  `bidang_studi` varchar(100) DEFAULT NULL,
  `target_kelas` varchar(100) DEFAULT NULL,
  `latar_belakang` text DEFAULT NULL,
  `metodologi` text DEFAULT NULL,
  `konten_draft` longtext DEFAULT NULL,
  `daftar_pustaka` text DEFAULT NULL,
  `file_gdrive_url` varchar(500) DEFAULT NULL,
  `cover_gdrive_url` varchar(500) DEFAULT NULL,
  `status_review` enum('draft','diajukan','disetujui','diterbitkan') DEFAULT 'draft',
  `catatan_reviewer` text DEFAULT NULL,
  `is_published_library` tinyint(1) DEFAULT 0,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_karya_guru` (`id_guru`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `guru_karya_ilmiah`
--

LOCK TABLES `guru_karya_ilmiah` WRITE;
/*!40000 ALTER TABLE `guru_karya_ilmiah` DISABLE KEYS */;
/*!40000 ALTER TABLE `guru_karya_ilmiah` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hari`
--

DROP TABLE IF EXISTS `hari`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `hari` (
  `id_hri` int(11) NOT NULL AUTO_INCREMENT,
  `nama_hri` varchar(50) NOT NULL,
  PRIMARY KEY (`id_hri`) USING BTREE
) ENGINE=MyISAM DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hari`
--

LOCK TABLES `hari` WRITE;
/*!40000 ALTER TABLE `hari` DISABLE KEYS */;
/*!40000 ALTER TABLE `hari` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `humas_kemitraan`
--

DROP TABLE IF EXISTS `humas_kemitraan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `humas_kemitraan` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `nama_mitra` varchar(200) NOT NULL,
  `kategori` enum('kemenag_pemerintah','kesehatan','perguruan_tinggi','pesantren','dudi','lembaga_sosial') NOT NULL DEFAULT 'kemenag_pemerintah',
  `nomor_mou` varchar(80) DEFAULT NULL,
  `ruang_lingkup` text DEFAULT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_berakhir` date DEFAULT NULL,
  `pic_mitra` varchar(120) DEFAULT NULL,
  `status` enum('aktif','segera_berakhir','selesai') NOT NULL DEFAULT 'aktif',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_kat` (`id_tp`,`kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `humas_kemitraan`
--

LOCK TABLES `humas_kemitraan` WRITE;
/*!40000 ALTER TABLE `humas_kemitraan` DISABLE KEYS */;
/*!40000 ALTER TABLE `humas_kemitraan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `humas_komite`
--

DROP TABLE IF EXISTS `humas_komite`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `humas_komite` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `jenis` enum('pengurus','rapat','aspirasi') NOT NULL DEFAULT 'pengurus',
  `nama_atau_agenda` varchar(255) NOT NULL,
  `jabatan_atau_pengirim` varchar(150) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `uraian` text DEFAULT NULL,
  `tindak_lanjut` text DEFAULT NULL,
  `status` enum('aktif','diproses','selesai') NOT NULL DEFAULT 'aktif',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_jenis` (`id_tp`,`jenis`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `humas_komite`
--

LOCK TABLES `humas_komite` WRITE;
/*!40000 ALTER TABLE `humas_komite` DISABLE KEYS */;
/*!40000 ALTER TABLE `humas_komite` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `humas_proker`
--

DROP TABLE IF EXISTS `humas_proker`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `humas_proker` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `siklus` enum('tahunan','semester','bulanan','mingguan','harian') NOT NULL DEFAULT 'semester',
  `bidang` varchar(80) NOT NULL DEFAULT 'Kehumasan',
  `nama_program` varchar(255) NOT NULL,
  `indikator_mutu` varchar(255) DEFAULT NULL,
  `regulasi_acuan` varchar(180) DEFAULT NULL,
  `target_waktu` varchar(100) DEFAULT NULL,
  `pic_nama` varchar(120) DEFAULT 'Wakamad Humas',
  `status` enum('belum','berjalan','selesai','tertunda') NOT NULL DEFAULT 'belum',
  `realisasi_persen` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `catatan` text DEFAULT NULL,
  `urutan` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_siklus` (`id_tp`,`siklus`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `humas_proker`
--

LOCK TABLES `humas_proker` WRITE;
/*!40000 ALTER TABLE `humas_proker` DISABLE KEYS */;
/*!40000 ALTER TABLE `humas_proker` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `humas_publikasi`
--

DROP TABLE IF EXISTS `humas_publikasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `humas_publikasi` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `kanal` enum('website','instagram','youtube','portal_kemenag','media_lokal','buletin') NOT NULL DEFAULT 'website',
  `judul_konten` varchar(255) NOT NULL,
  `tautan_url` varchar(255) DEFAULT NULL,
  `penulis` varchar(120) DEFAULT 'Tim Humas Madrasah',
  `status` enum('draft','terbit') NOT NULL DEFAULT 'terbit',
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_kanal` (`id_tp`,`kanal`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `humas_publikasi`
--

LOCK TABLES `humas_publikasi` WRITE;
/*!40000 ALTER TABLE `humas_publikasi` DISABLE KEYS */;
/*!40000 ALTER TABLE `humas_publikasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `humas_tamu_ppid`
--

DROP TABLE IF EXISTS `humas_tamu_ppid`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `humas_tamu_ppid` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `jenis` enum('buku_tamu','ppid') NOT NULL DEFAULT 'buku_tamu',
  `tanggal` date NOT NULL,
  `nama_tamu_pemohon` varchar(150) NOT NULL,
  `instansi` varchar(150) DEFAULT NULL,
  `keperluan_informasi` text NOT NULL,
  `penerima_petugas` varchar(120) DEFAULT 'Wakamad Humas / Piket',
  `status` enum('tercatat','diproses','selesai') NOT NULL DEFAULT 'selesai',
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_jenis` (`id_tp`,`jenis`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `humas_tamu_ppid`
--

LOCK TABLES `humas_tamu_ppid` WRITE;
/*!40000 ALTER TABLE `humas_tamu_ppid` DISABLE KEYS */;
/*!40000 ALTER TABLE `humas_tamu_ppid` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ib_diagnostik`
--

DROP TABLE IF EXISTS `ib_diagnostik`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ib_diagnostik` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `gaya_belajar` enum('Visual','Auditori','Kinestetik','Campuran') DEFAULT 'Visual',
  `kesiapan_belajar` enum('Perlu Bimbingan','Cukup Siap','Sangat Siap') DEFAULT 'Cukup Siap',
  `minat_bakat` varchar(200) DEFAULT NULL,
  `catatan_diferensiasi` varchar(255) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_ib_diag_siswa` (`id_tp`,`id_smt`,`id_siswa`),
  KEY `idx_ib_diag_kelas` (`id_tp`,`id_smt`,`id_kelas`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ib_diagnostik`
--

LOCK TABLES `ib_diagnostik` WRITE;
/*!40000 ALTER TABLE `ib_diagnostik` DISABLE KEYS */;
/*!40000 ALTER TABLE `ib_diagnostik` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ib_remedial_pengayaan`
--

DROP TABLE IF EXISTS `ib_remedial_pengayaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ib_remedial_pengayaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_mapel` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `jenis` enum('remedial','pengayaan') NOT NULL DEFAULT 'remedial',
  `sumber_nilai` varchar(100) DEFAULT 'Sumatif / CBT',
  `nilai_awal` decimal(5,2) DEFAULT NULL,
  `kktp_target` decimal(5,2) DEFAULT 75.00,
  `bentuk_layanan` varchar(150) DEFAULT 'Bimbingan Perorangan & Tugas Ulang',
  `jadwal_pelaksanaan` date DEFAULT NULL,
  `nilai_akhir` decimal(5,2) DEFAULT NULL,
  `status` enum('terjadwal','proses','tuntas') DEFAULT 'terjadwal',
  `catatan_guru` text DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ib_rem_ctx` (`id_tp`,`id_smt`,`jenis`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ib_remedial_pengayaan`
--

LOCK TABLES `ib_remedial_pengayaan` WRITE;
/*!40000 ALTER TABLE `ib_remedial_pengayaan` DISABLE KEYS */;
/*!40000 ALTER TABLE `ib_remedial_pengayaan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jabatan_guru`
--

DROP TABLE IF EXISTS `jabatan_guru`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jabatan_guru` (
  `id_jabatan_guru` varchar(50) NOT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `id_jabatan` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT 0,
  `mapel_kelas` longtext DEFAULT NULL,
  `ekstra_kelas` longtext DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  PRIMARY KEY (`id_jabatan_guru`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jabatan_guru`
--

LOCK TABLES `jabatan_guru` WRITE;
/*!40000 ALTER TABLE `jabatan_guru` DISABLE KEYS */;
/*!40000 ALTER TABLE `jabatan_guru` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
  UNIQUE KEY `uq_tp_smt_mapel` (`id_tp`,`id_smt`,`id_mapel`)
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jadwal_mapel_bobot`
--

LOCK TABLES `jadwal_mapel_bobot` WRITE;
/*!40000 ALTER TABLE `jadwal_mapel_bobot` DISABLE KEYS */;
INSERT INTO `jadwal_mapel_bobot` VALUES
(42,7,1,264,2,'2'),
(76,0,1,544,4,'2+2'),
(77,0,1,543,2,'2'),
(78,0,1,542,4,'2+2'),
(81,0,1,572,4,'2+2'),
(82,0,1,571,2,'2'),
(83,0,1,570,4,'2+2'),
(86,0,1,596,4,'2+2'),
(87,0,1,595,2,'2'),
(88,0,1,594,4,'2+2'),
(91,0,1,617,4,'2+2'),
(92,0,1,616,2,'2'),
(93,0,1,615,4,'2+2'),
(96,7,1,643,4,'2+2'),
(97,7,1,642,2,'2'),
(98,7,1,641,4,'2+2'),
(101,7,1,662,4,'2+2'),
(102,7,1,661,2,'2'),
(103,7,1,660,4,'2+2'),
(106,7,1,681,4,'2+2'),
(107,7,1,680,2,'2'),
(108,7,1,679,4,'2+2'),
(111,7,1,696,4,'2+2'),
(112,7,1,695,2,'2'),
(113,7,1,694,4,'2+2'),
(116,7,1,758,4,'2+2'),
(117,7,1,757,2,'2'),
(118,7,1,756,4,'2+2'),
(121,7,1,780,4,'2+2'),
(122,7,1,779,2,'2'),
(123,7,1,778,4,'2+2');
/*!40000 ALTER TABLE `jadwal_mapel_bobot` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_catatan_mapel`
--

DROP TABLE IF EXISTS `kelas_catatan_mapel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas_catatan_mapel` (
  `id_catatan` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `type` int(11) NOT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `level` varchar(1) NOT NULL DEFAULT '0',
  `tgl` datetime NOT NULL DEFAULT current_timestamp(),
  `text` mediumtext NOT NULL,
  `readed` varchar(22) NOT NULL DEFAULT '0',
  `reading` longtext DEFAULT NULL COMMENT 'array id_siswa yang membaca',
  `jml` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_catatan`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_catatan_mapel`
--

LOCK TABLES `kelas_catatan_mapel` WRITE;
/*!40000 ALTER TABLE `kelas_catatan_mapel` DISABLE KEYS */;
/*!40000 ALTER TABLE `kelas_catatan_mapel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_catatan_wali`
--

DROP TABLE IF EXISTS `kelas_catatan_wali`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas_catatan_wali` (
  `id_catatan` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `type` int(11) NOT NULL COMMENT '1=semua siswa, 2=per siswa',
  `level` varchar(1) NOT NULL COMMENT '1=saran, 2=teguran, 3=peringatan, 4=sangsi',
  `tgl` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `id_siswa` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `text` mediumtext NOT NULL,
  `readed` varchar(22) NOT NULL DEFAULT '0',
  `reading` longtext DEFAULT NULL,
  `jml` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_catatan`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=85 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_catatan_wali`
--

LOCK TABLES `kelas_catatan_wali` WRITE;
/*!40000 ALTER TABLE `kelas_catatan_wali` DISABLE KEYS */;
/*!40000 ALTER TABLE `kelas_catatan_wali` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_ekstra`
--

DROP TABLE IF EXISTS `kelas_ekstra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas_ekstra` (
  `id_kelas_ekstra` varchar(50) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `ekstra` longtext NOT NULL,
  PRIMARY KEY (`id_kelas_ekstra`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_ekstra`
--

LOCK TABLES `kelas_ekstra` WRITE;
/*!40000 ALTER TABLE `kelas_ekstra` DISABLE KEYS */;
INSERT INTO `kelas_ekstra` VALUES
('111',1,1,1,'a:3:{i:0;s:1:\"1\";i:1;s:1:\"2\";i:2;s:1:\"3\";}'),
('112',1,1,2,'a:2:{i:0;s:1:\"1\";i:1;s:1:\"2\";}');
/*!40000 ALTER TABLE `kelas_ekstra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_jadwal_kbm`
--

DROP TABLE IF EXISTS `kelas_jadwal_kbm`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas_jadwal_kbm` (
  `id_kbm` int(11) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `kbm_jam_pel` int(11) NOT NULL,
  `kbm_jam_mulai` varchar(5) NOT NULL,
  `kbm_jml_mapel_hari` int(11) NOT NULL,
  `istirahat` mediumtext NOT NULL,
  PRIMARY KEY (`id_kbm`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_jadwal_kbm`
--

LOCK TABLES `kelas_jadwal_kbm` WRITE;
/*!40000 ALTER TABLE `kelas_jadwal_kbm` DISABLE KEYS */;
/*!40000 ALTER TABLE `kelas_jadwal_kbm` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_jadwal_mapel`
--

DROP TABLE IF EXISTS `kelas_jadwal_mapel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas_jadwal_mapel` (
  `id_jadwal` int(11) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_hari` int(11) NOT NULL,
  `jam_ke` int(11) NOT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_jadwal`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_jadwal_mapel`
--

LOCK TABLES `kelas_jadwal_mapel` WRITE;
/*!40000 ALTER TABLE `kelas_jadwal_mapel` DISABLE KEYS */;
/*!40000 ALTER TABLE `kelas_jadwal_mapel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_jadwal_materi`
--

DROP TABLE IF EXISTS `kelas_jadwal_materi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas_jadwal_materi` (
  `id_kjm` varchar(50) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_materi` int(11) DEFAULT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `jadwal_materi` varchar(20) NOT NULL,
  `jenis` int(11) DEFAULT NULL COMMENT '1=materi, 2=tugas',
  PRIMARY KEY (`id_kjm`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_jadwal_materi`
--

LOCK TABLES `kelas_jadwal_materi` WRITE;
/*!40000 ALTER TABLE `kelas_jadwal_materi` DISABLE KEYS */;
/*!40000 ALTER TABLE `kelas_jadwal_materi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_materi`
--

DROP TABLE IF EXISTS `kelas_materi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas_materi` (
  `id_materi` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL DEFAULT 1,
  `id_smt` int(11) NOT NULL DEFAULT 1,
  `kode_materi` mediumtext NOT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `materi_kelas` mediumtext NOT NULL,
  `id_mapel` int(11) DEFAULT 0,
  `kode_mapel` varchar(300) DEFAULT NULL,
  `judul_materi` mediumtext NOT NULL,
  `isi_materi` longtext NOT NULL,
  `file` longtext DEFAULT NULL,
  `link_file` varchar(255) DEFAULT NULL,
  `tgl_mulai` datetime DEFAULT NULL,
  `created_on` datetime DEFAULT NULL,
  `updated_on` datetime DEFAULT current_timestamp(),
  `status` int(11) DEFAULT NULL,
  `youtube` varchar(255) NOT NULL,
  `jenis` int(11) NOT NULL DEFAULT 1 COMMENT '1=materi, 2=tugas',
  PRIMARY KEY (`id_materi`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=1070 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_materi`
--

LOCK TABLES `kelas_materi` WRITE;
/*!40000 ALTER TABLE `kelas_materi` DISABLE KEYS */;
/*!40000 ALTER TABLE `kelas_materi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_siswa`
--

DROP TABLE IF EXISTS `kelas_siswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas_siswa` (
  `id_kelas_siswa` int(11) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_kelas_siswa`) USING BTREE,
  UNIQUE KEY `id_kelas_siswa_idx` (`id_kelas_siswa`) USING BTREE,
  KEY `id_siswa_idx` (`id_siswa`) USING BTREE,
  KEY `Id_kelas` (`id_kelas`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_siswa`
--

LOCK TABLES `kelas_siswa` WRITE;
/*!40000 ALTER TABLE `kelas_siswa` DISABLE KEYS */;
INSERT INTO `kelas_siswa` VALUES
(1,7,2,102109,1458),
(2,7,2,102110,1459),
(3,7,2,102111,1460),
(4,7,2,102112,1461),
(5,7,2,102113,1458),
(6,7,2,102114,1459),
(7,7,2,102115,1460),
(8,7,2,102116,1461),
(9,7,2,102117,1458),
(10,7,2,102118,1459),
(11,7,2,102119,1460),
(12,7,2,102120,1461),
(13,7,2,102121,1458),
(14,7,2,102122,1459),
(15,7,2,102123,1460),
(16,7,2,102124,1461),
(17,7,2,102125,1458),
(18,7,2,102126,1459);
/*!40000 ALTER TABLE `kelas_siswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kelas_struktur`
--

DROP TABLE IF EXISTS `kelas_struktur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kelas_struktur` (
  `id_kelas` int(11) NOT NULL AUTO_INCREMENT,
  `ketua` int(11) DEFAULT NULL,
  `wakil_ketua` int(11) DEFAULT NULL,
  `sekretaris_1` int(11) DEFAULT NULL,
  `sekretaris_2` int(11) DEFAULT NULL,
  `bendahara_1` int(11) DEFAULT NULL,
  `bendahara_2` int(11) DEFAULT NULL,
  `sie_ekstrakurikuler` int(11) DEFAULT NULL,
  `sie_upacara` int(11) DEFAULT NULL,
  `sie_olahraga` int(11) DEFAULT NULL,
  `sie_keagamaan` int(11) DEFAULT NULL,
  `sie_keamanan` int(11) DEFAULT NULL,
  `sie_ketertiban` int(11) DEFAULT NULL,
  `sie_kebersihan` int(11) DEFAULT NULL,
  `sie_keindahan` int(11) DEFAULT NULL,
  `sie_kesehatan` int(11) DEFAULT NULL,
  `sie_kekeluargaan` int(11) DEFAULT NULL,
  `sie_humas` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_kelas`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kelas_struktur`
--

LOCK TABLES `kelas_struktur` WRITE;
/*!40000 ALTER TABLE `kelas_struktur` DISABLE KEYS */;
/*!40000 ALTER TABLE `kelas_struktur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kesiswaan_ekskul_jurnal`
--

DROP TABLE IF EXISTS `kesiswaan_ekskul_jurnal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kesiswaan_ekskul_jurnal` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL DEFAULT 1,
  `id_ekstra` int(11) NOT NULL,
  `pembina_nama` varchar(120) NOT NULL,
  `tanggal` date NOT NULL,
  `materi_latihan` varchar(255) NOT NULL,
  `jumlah_hadir` int(11) NOT NULL DEFAULT 0,
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_ekstra` (`id_tp`,`id_ekstra`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kesiswaan_ekskul_jurnal`
--

LOCK TABLES `kesiswaan_ekskul_jurnal` WRITE;
/*!40000 ALTER TABLE `kesiswaan_ekskul_jurnal` DISABLE KEYS */;
/*!40000 ALTER TABLE `kesiswaan_ekskul_jurnal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kesiswaan_layanan`
--

DROP TABLE IF EXISTS `kesiswaan_layanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kesiswaan_layanan` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `jenis_layanan` enum('pip','beasiswa','uks','mutasi_masuk','mutasi_keluar') NOT NULL DEFAULT 'pip',
  `id_siswa` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `judul_keterangan` varchar(255) NOT NULL,
  `nominal_atau_tujuan` varchar(180) DEFAULT NULL,
  `nomor_surat` varchar(80) DEFAULT NULL,
  `tahap_atau_status` varchar(80) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_jenis` (`id_tp`,`jenis_layanan`),
  KEY `idx_siswa` (`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kesiswaan_layanan`
--

LOCK TABLES `kesiswaan_layanan` WRITE;
/*!40000 ALTER TABLE `kesiswaan_layanan` DISABLE KEYS */;
/*!40000 ALTER TABLE `kesiswaan_layanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kesiswaan_matsama`
--

DROP TABLE IF EXISTS `kesiswaan_matsama`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kesiswaan_matsama` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `hari_ke` tinyint(2) NOT NULL DEFAULT 1,
  `tanggal` date NOT NULL,
  `waktu` varchar(40) NOT NULL DEFAULT '07.30 - 09.00',
  `kategori` enum('moderasi_beragama','budaya_madrasah','anti_kekerasan','kurikulum_kbc','osim_ekskul','ibadah_karakter') NOT NULL DEFAULT 'budaya_madrasah',
  `materi` varchar(255) NOT NULL,
  `pemateri` varchar(120) DEFAULT NULL,
  `tempat` varchar(120) DEFAULT 'Aula Madrasah',
  `status` enum('terjadwal','selesai') NOT NULL DEFAULT 'selesai',
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_hari` (`id_tp`,`hari_ke`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kesiswaan_matsama`
--

LOCK TABLES `kesiswaan_matsama` WRITE;
/*!40000 ALTER TABLE `kesiswaan_matsama` DISABLE KEYS */;
/*!40000 ALTER TABLE `kesiswaan_matsama` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kesiswaan_osim`
--

DROP TABLE IF EXISTS `kesiswaan_osim`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kesiswaan_osim` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `jenis` enum('pengurus','kegiatan') NOT NULL DEFAULT 'pengurus',
  `id_siswa` int(11) DEFAULT NULL,
  `jabatan_sekbid` varchar(120) DEFAULT NULL,
  `nama_kegiatan` varchar(255) DEFAULT NULL,
  `tanggal` date DEFAULT NULL,
  `status` enum('aktif','terjadwal','berjalan','selesai') NOT NULL DEFAULT 'aktif',
  `catatan` text DEFAULT NULL,
  `urutan` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_jenis` (`id_tp`,`jenis`)
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kesiswaan_osim`
--

LOCK TABLES `kesiswaan_osim` WRITE;
/*!40000 ALTER TABLE `kesiswaan_osim` DISABLE KEYS */;
/*!40000 ALTER TABLE `kesiswaan_osim` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kesiswaan_prestasi`
--

DROP TABLE IF EXISTS `kesiswaan_prestasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kesiswaan_prestasi` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `ajang` enum('OMI_KSM','OMI_MYRES','OSN','AKSIOMA','POSPEDA','LAINNYA') NOT NULL DEFAULT 'OMI_KSM',
  `nama_lomba` varchar(255) NOT NULL,
  `bidang` varchar(120) DEFAULT NULL,
  `tingkat` enum('madrasah','kabupaten','provinsi','nasional','internasional') NOT NULL DEFAULT 'kabupaten',
  `peringkat` varchar(80) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `pembina_nama` varchar(120) DEFAULT NULL,
  `status` enum('pembinaan','berangkat','juara','partisipasi') NOT NULL DEFAULT 'pembinaan',
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_ajang` (`id_tp`,`ajang`),
  KEY `idx_siswa` (`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kesiswaan_prestasi`
--

LOCK TABLES `kesiswaan_prestasi` WRITE;
/*!40000 ALTER TABLE `kesiswaan_prestasi` DISABLE KEYS */;
/*!40000 ALTER TABLE `kesiswaan_prestasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kesiswaan_proker`
--

DROP TABLE IF EXISTS `kesiswaan_proker`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kesiswaan_proker` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL DEFAULT 1,
  `siklus` enum('tahunan','semester','bulanan','mingguan','harian') NOT NULL DEFAULT 'semester',
  `bidang` varchar(80) NOT NULL DEFAULT 'Pembinaan Kesiswaan',
  `nama_program` varchar(255) NOT NULL,
  `tujuan` text DEFAULT NULL,
  `indikator_mutu` varchar(255) DEFAULT NULL,
  `regulasi_acuan` varchar(180) DEFAULT NULL,
  `target_waktu` varchar(100) DEFAULT NULL,
  `pic_nama` varchar(120) DEFAULT 'Wakamad Kesiswaan',
  `status` enum('belum','berjalan','selesai','tertunda') NOT NULL DEFAULT 'belum',
  `realisasi_persen` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `catatan` text DEFAULT NULL,
  `urutan` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_siklus` (`id_tp`,`siklus`)
) ENGINE=InnoDB AUTO_INCREMENT=101 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kesiswaan_proker`
--

LOCK TABLES `kesiswaan_proker` WRITE;
/*!40000 ALTER TABLE `kesiswaan_proker` DISABLE KEYS */;
/*!40000 ALTER TABLE `kesiswaan_proker` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kesiswaan_tppk`
--

DROP TABLE IF EXISTS `kesiswaan_tppk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kesiswaan_tppk` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `kode_kasus` varchar(40) NOT NULL,
  `tanggal_lapor` date NOT NULL,
  `kategori_kekerasan` enum('perundungan','fisik','verbal','digital','seksual','intoleransi') NOT NULL DEFAULT 'perundungan',
  `id_siswa_terlapor` int(11) DEFAULT NULL,
  `ringkasan_rahasia` text NOT NULL,
  `langkah_penanganan` text DEFAULT NULL,
  `status` enum('investigasi','pendampingan','selesai') NOT NULL DEFAULT 'investigasi',
  `ditangani_oleh` varchar(120) DEFAULT 'Tim TPPK & Guru BK',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_status` (`id_tp`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=104 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kesiswaan_tppk`
--

LOCK TABLES `kesiswaan_tppk` WRITE;
/*!40000 ALTER TABLE `kesiswaan_tppk` DISABLE KEYS */;
/*!40000 ALTER TABLE `kesiswaan_tppk` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=251 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=173 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_bku_transaksi`
--

LOCK TABLES `keu_bku_transaksi` WRITE;
/*!40000 ALTER TABLE `keu_bku_transaksi` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_bku_transaksi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_byog_checkout`
--

DROP TABLE IF EXISTS `keu_byog_checkout`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_byog_checkout` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_reference` varchar(120) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `tagihan_id` int(10) unsigned DEFAULT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `provider` varchar(40) NOT NULL,
  `method` varchar(20) NOT NULL,
  `principal` decimal(14,2) NOT NULL,
  `fee` decimal(14,2) NOT NULL,
  `total` decimal(14,2) NOT NULL,
  `payload_json` text DEFAULT NULL,
  `status` enum('pending','paid','failed','expired','refunded') NOT NULL DEFAULT 'pending',
  `paid_at` datetime DEFAULT NULL,
  `webhook_event_id` varchar(120) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_payment_reference` (`payment_reference`),
  UNIQUE KEY `uq_webhook_event` (`webhook_event_id`),
  KEY `idx_siswa_status` (`id_siswa`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_byog_checkout`
--

LOCK TABLES `keu_byog_checkout` WRITE;
/*!40000 ALTER TABLE `keu_byog_checkout` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_byog_checkout` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_byog_config`
--

DROP TABLE IF EXISTS `keu_byog_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_byog_config` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `provider` enum('midtrans','xendit','duitku','tripay','custom') NOT NULL,
  `merchant_code` varchar(120) DEFAULT NULL,
  `api_key` text DEFAULT NULL,
  `callback_secret` text DEFAULT NULL,
  `admin_fee_mode` enum('surcharge_parent','absorb_school') NOT NULL DEFAULT 'surcharge_parent',
  `qris_fee_percent` decimal(6,3) NOT NULL DEFAULT 0.700,
  `va_fee_flat` decimal(14,2) NOT NULL DEFAULT 5000.00,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_byog_config`
--

LOCK TABLES `keu_byog_config` WRITE;
/*!40000 ALTER TABLE `keu_byog_config` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_byog_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_config`
--

DROP TABLE IF EXISTS `keu_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_config` (
  `cfg_key` varchar(60) NOT NULL,
  `cfg_val` varchar(255) NOT NULL,
  PRIMARY KEY (`cfg_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_config`
--

LOCK TABLES `keu_config` WRITE;
/*!40000 ALTER TABLE `keu_config` DISABLE KEYS */;
INSERT INTO `keu_config` VALUES
('auto_apply_deposit','0'),
('kas_kelas_aktif','1'),
('kwitansi_prefix','KWT-NOS'),
('ortu_lihat_kas_kelas','1'),
('walikelas_lihat_tagihan','0');
/*!40000 ALTER TABLE `keu_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_kas_kelas_audit`
--

DROP TABLE IF EXISTS `keu_kas_kelas_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_kas_kelas_audit` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `mutasi_id` int(10) unsigned NOT NULL,
  `aksi` varchar(20) NOT NULL,
  `snapshot_json` text NOT NULL,
  `alasan` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kka_mutasi` (`mutasi_id`)
) ENGINE=InnoDB AUTO_INCREMENT=153 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_kas_kelas_audit`
--

LOCK TABLES `keu_kas_kelas_audit` WRITE;
/*!40000 ALTER TABLE `keu_kas_kelas_audit` DISABLE KEYS */;
INSERT INTO `keu_kas_kelas_audit` VALUES
(5,5,'create','{\"id_kelas\":90,\"tipe\":\"masuk_iuran\",\"id_siswa\":100189,\"tanggal\":\"2026-11-29\",\"nominal\":5000,\"keterangan\":\"B6-11BCB235-2823428 Iuran\"}',NULL,617,'2026-11-29 20:51:41'),
(6,5,'delete','{\"id\":\"5\",\"id_kelas\":\"90\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100189\",\"tanggal\":\"2026-11-29\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-11BCB235-2823428 Iuran\",\"bukti_file\":\"uploads\\/keuangan\\/private\\/kas-kelas\\/d1e3e841e291f158f661c7f379be65b8.pdf\",\"created_by\":\"617\",\"created_at\":\"2026-11-29 20:51:41\"}','B6-11BCB235-2823428 Koreksi',617,'2026-11-29 20:51:41'),
(9,8,'create','{\"id_kelas\":92,\"tipe\":\"masuk_iuran\",\"id_siswa\":100192,\"tanggal\":\"2026-11-29\",\"nominal\":5000,\"keterangan\":\"B6-92CCD1EE-2843047 Iuran\"}',NULL,623,'2026-11-29 21:34:16'),
(10,8,'delete','{\"id\":\"8\",\"id_kelas\":\"92\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100192\",\"tanggal\":\"2026-11-29\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-92CCD1EE-2843047 Iuran\",\"bukti_file\":\"uploads\\/keuangan\\/private\\/kas-kelas\\/cb164f666190243d4fa70bf0f8d2ddcc.pdf\",\"created_by\":\"623\",\"created_at\":\"2026-11-29 21:34:16\"}','B6-92CCD1EE-2843047 Koreksi',623,'2026-11-29 21:34:16'),
(13,11,'create','{\"id_kelas\":94,\"tipe\":\"masuk_iuran\",\"id_siswa\":100195,\"tanggal\":\"2026-11-29\",\"nominal\":5000,\"keterangan\":\"B6-59D2A06D-2859471 Iuran\"}',NULL,629,'2026-11-29 22:07:55'),
(14,11,'delete','{\"id\":\"11\",\"id_kelas\":\"94\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100195\",\"tanggal\":\"2026-11-29\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-59D2A06D-2859471 Iuran\",\"bukti_file\":\"uploads\\/keuangan\\/private\\/kas-kelas\\/5cc3acc15f89b340f39edc0d655f4ffc.pdf\",\"created_by\":\"629\",\"created_at\":\"2026-11-29 22:07:55\"}','B6-59D2A06D-2859471 Koreksi',629,'2026-11-29 22:07:55'),
(17,14,'create','{\"id_kelas\":96,\"tipe\":\"masuk_iuran\",\"id_siswa\":100198,\"tanggal\":\"2026-11-29\",\"nominal\":5000,\"keterangan\":\"B6-06F9F54E-2859833 Iuran\"}',NULL,635,'2026-11-29 22:08:33'),
(18,14,'delete','{\"id\":\"14\",\"id_kelas\":\"96\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100198\",\"tanggal\":\"2026-11-29\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-06F9F54E-2859833 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/b4ca80eb210babf2b19f2eadd01cca11.pdf\",\"created_by\":\"635\",\"created_at\":\"2026-11-29 22:08:33\"}','B6-06F9F54E-2859833 Koreksi',635,'2026-11-29 22:08:33'),
(21,17,'create','{\"id_kelas\":98,\"tipe\":\"masuk_iuran\",\"id_siswa\":100201,\"tanggal\":\"2026-11-29\",\"nominal\":5000,\"keterangan\":\"B6-880A1E81-2860001 Iuran\"}',NULL,641,'2026-11-29 22:08:51'),
(22,17,'delete','{\"id\":\"17\",\"id_kelas\":\"98\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100201\",\"tanggal\":\"2026-11-29\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-880A1E81-2860001 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/a59080d8c7707568cb5f27ec289142ee.pdf\",\"created_by\":\"641\",\"created_at\":\"2026-11-29 22:08:51\"}','B6-880A1E81-2860001 Koreksi',641,'2026-11-29 22:08:51'),
(25,20,'create','{\"id_kelas\":100,\"tipe\":\"masuk_iuran\",\"id_siswa\":100204,\"tanggal\":\"2026-11-29\",\"nominal\":5000,\"keterangan\":\"B6-A1E76D49-2861034 Iuran\"}',NULL,647,'2026-11-29 22:10:39'),
(26,20,'delete','{\"id\":\"20\",\"id_kelas\":\"100\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100204\",\"tanggal\":\"2026-11-29\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-A1E76D49-2861034 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/b33c5b52701e3c602227552bcd1bbe6e.pdf.php\",\"created_by\":\"647\",\"created_at\":\"2026-11-29 22:10:39\"}','B6-A1E76D49-2861034 Koreksi',647,'2026-11-29 22:10:39'),
(29,23,'create','{\"id_kelas\":102,\"tipe\":\"masuk_iuran\",\"id_siswa\":100207,\"tanggal\":\"2026-11-29\",\"nominal\":5000,\"keterangan\":\"B6-CCBB22F0-2862602 Iuran\"}',NULL,653,'2026-11-29 22:13:04'),
(30,23,'delete','{\"id\":\"23\",\"id_kelas\":\"102\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100207\",\"tanggal\":\"2026-11-29\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-CCBB22F0-2862602 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/39e304e6f265824eb98f5ffd714b42d4.pdf.php\",\"created_by\":\"653\",\"created_at\":\"2026-11-29 22:13:04\"}','B6-CCBB22F0-2862602 Koreksi',653,'2026-11-29 22:13:04'),
(33,26,'create','{\"id_kelas\":110,\"tipe\":\"masuk_iuran\",\"id_siswa\":100217,\"tanggal\":\"2026-11-29\",\"nominal\":5000,\"keterangan\":\"B6-5985AD48-2863182 Iuran\"}',NULL,686,'2026-11-29 22:13:49'),
(34,26,'delete','{\"id\":\"26\",\"id_kelas\":\"110\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100217\",\"tanggal\":\"2026-11-29\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-5985AD48-2863182 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/c43db91140be5fbdf6ad2995cb179149.pdf.php\",\"created_by\":\"686\",\"created_at\":\"2026-11-29 22:13:49\"}','B6-5985AD48-2863182 Koreksi',686,'2026-11-29 22:13:49'),
(37,29,'create','{\"id_kelas\":126,\"tipe\":\"masuk_iuran\",\"id_siswa\":100243,\"tanggal\":\"2026-11-29\",\"nominal\":5000,\"keterangan\":\"B6-37917057-2887107 Iuran\"}',NULL,753,'2026-11-29 23:03:54'),
(38,29,'delete','{\"id\":\"29\",\"id_kelas\":\"126\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100243\",\"tanggal\":\"2026-11-29\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-37917057-2887107 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/354a307a17f98b7ef41b77f15a5f35cb.pdf.php\",\"created_by\":\"753\",\"created_at\":\"2026-11-29 23:03:54\"}','B6-37917057-2887107 Koreksi',753,'2026-11-29 23:03:54'),
(41,32,'create','{\"id_kelas\":186,\"tipe\":\"masuk_iuran\",\"id_siswa\":100326,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-4B1F7E67-3014440 Iuran\"}',NULL,916,'2026-11-30 05:24:44'),
(42,32,'delete','{\"id\":\"32\",\"id_kelas\":\"186\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100326\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-4B1F7E67-3014440 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/2b8303d0fb4bf8b04cbe244e59d1ab8f.pdf.php\",\"created_by\":\"916\",\"created_at\":\"2026-11-30 05:24:44\"}','B6-4B1F7E67-3014440 Koreksi',916,'2026-11-30 05:24:44'),
(45,35,'create','{\"id_kelas\":214,\"tipe\":\"masuk_iuran\",\"id_siswa\":100358,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-CE5CDA58-3024753 Iuran\"}',NULL,1003,'2026-11-30 05:44:12'),
(46,35,'delete','{\"id\":\"35\",\"id_kelas\":\"214\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100358\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-CE5CDA58-3024753 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/83cf09c660655f0bb7af680cb5237af0.pdf.php\",\"created_by\":\"1003\",\"created_at\":\"2026-11-30 05:44:12\"}','B6-CE5CDA58-3024753 Koreksi',1003,'2026-11-30 05:44:12'),
(49,38,'create','{\"id_kelas\":234,\"tipe\":\"masuk_iuran\",\"id_siswa\":100379,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-2C50CA3A-3041781 Iuran\"}',NULL,1073,'2026-11-30 06:16:21'),
(50,38,'delete','{\"id\":\"38\",\"id_kelas\":\"234\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100379\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-2C50CA3A-3041781 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/01dcb96b5592648c6c63418e39f04d6a.pdf.php\",\"created_by\":\"1073\",\"created_at\":\"2026-11-30 06:16:21\"}','B6-2C50CA3A-3041781 Koreksi',1073,'2026-11-30 06:16:21'),
(53,41,'create','{\"id_kelas\":253,\"tipe\":\"masuk_iuran\",\"id_siswa\":100398,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-5EF10DD0-3053231 Iuran\"}',NULL,1144,'2026-11-30 06:37:46'),
(54,41,'delete','{\"id\":\"41\",\"id_kelas\":\"253\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100398\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-5EF10DD0-3053231 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/740433303d441c13f2573f99108dcd9b.pdf.php\",\"created_by\":\"1144\",\"created_at\":\"2026-11-30 06:37:46\"}','B6-5EF10DD0-3053231 Koreksi',1144,'2026-11-30 06:37:46'),
(57,44,'create','{\"id_kelas\":270,\"tipe\":\"masuk_iuran\",\"id_siswa\":100417,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-6E05DADD-3054339 Iuran\"}',NULL,1211,'2026-11-30 06:39:20'),
(58,44,'delete','{\"id\":\"44\",\"id_kelas\":\"270\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100417\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-6E05DADD-3054339 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/f3c532dbd2abcdbbab18730cfd5d4bf7.pdf.php\",\"created_by\":\"1211\",\"created_at\":\"2026-11-30 06:39:20\"}','B6-6E05DADD-3054339 Koreksi',1211,'2026-11-30 06:39:20'),
(61,47,'create','{\"id_kelas\":303,\"tipe\":\"masuk_iuran\",\"id_siswa\":100454,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-D16BD4CA-3084020 Iuran\"}',NULL,1318,'2026-11-30 07:40:37'),
(62,47,'delete','{\"id\":\"47\",\"id_kelas\":\"303\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100454\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-D16BD4CA-3084020 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/5ed96b23dcfb071f15cfbe3c077f3dbc.pdf.php\",\"created_by\":\"1318\",\"created_at\":\"2026-11-30 07:40:37\"}','B6-D16BD4CA-3084020 Koreksi',1318,'2026-11-30 07:40:37'),
(65,50,'create','{\"id_kelas\":322,\"tipe\":\"masuk_iuran\",\"id_siswa\":100477,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-645ACF6B-3159453 Iuran\"}',NULL,1390,'2026-11-30 11:16:03'),
(66,50,'delete','{\"id\":\"50\",\"id_kelas\":\"322\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100477\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-645ACF6B-3159453 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/1f73c280e99ebb99aad65c3397480d3f.pdf.php\",\"created_by\":\"1390\",\"created_at\":\"2026-11-30 11:16:03\"}','B6-645ACF6B-3159453 Koreksi',1390,'2026-11-30 11:16:03'),
(69,53,'create','{\"id_kelas\":372,\"tipe\":\"masuk_iuran\",\"id_siswa\":100528,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-27E5739B-3191588 Iuran\"}',NULL,1497,'2026-11-30 12:24:10'),
(70,53,'delete','{\"id\":\"53\",\"id_kelas\":\"372\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100528\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-27E5739B-3191588 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/df70205e2978083e935876c258915d7a.pdf.php\",\"created_by\":\"1497\",\"created_at\":\"2026-11-30 12:24:10\"}','B6-27E5739B-3191588 Koreksi',1497,'2026-11-30 12:24:10'),
(73,56,'create','{\"id_kelas\":403,\"tipe\":\"masuk_iuran\",\"id_siswa\":100561,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-70325EE3-3200537 Iuran\"}',NULL,1584,'2026-11-30 12:43:29'),
(74,56,'delete','{\"id\":\"56\",\"id_kelas\":\"403\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100561\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-70325EE3-3200537 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/518e9ed2e728d18137b6c256267f3f39.pdf.php\",\"created_by\":\"1584\",\"created_at\":\"2026-11-30 12:43:29\"}','B6-70325EE3-3200537 Koreksi',1584,'2026-11-30 12:43:29'),
(77,59,'create','{\"id_kelas\":435,\"tipe\":\"masuk_iuran\",\"id_siswa\":100597,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-53565B5E-3204570 Iuran\"}',NULL,1671,'2026-11-30 12:50:46'),
(78,59,'delete','{\"id\":\"59\",\"id_kelas\":\"435\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100597\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-53565B5E-3204570 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/2c090816fa1af54bd05df5d4a393d432.pdf.php\",\"created_by\":\"1671\",\"created_at\":\"2026-11-30 12:50:46\"}','B6-53565B5E-3204570 Koreksi',1671,'2026-11-30 12:50:46'),
(81,62,'create','{\"id_kelas\":458,\"tipe\":\"masuk_iuran\",\"id_siswa\":100624,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-B251C425-3231939 Iuran\"}',NULL,1746,'2026-11-30 13:52:25'),
(82,62,'delete','{\"id\":\"62\",\"id_kelas\":\"458\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100624\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-B251C425-3231939 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/e31e6934dff723b922866eb724d601f6.pdf.php\",\"created_by\":\"1746\",\"created_at\":\"2026-11-30 13:52:25\"}','B6-B251C425-3231939 Koreksi',1746,'2026-11-30 13:52:25'),
(85,65,'create','{\"id_kelas\":478,\"tipe\":\"masuk_iuran\",\"id_siswa\":100648,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-5AC4EFC5-3324532 Iuran\"}',NULL,1827,'2026-11-30 17:22:41'),
(86,65,'delete','{\"id\":\"65\",\"id_kelas\":\"478\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100648\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-5AC4EFC5-3324532 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/85838b66ad3c94abaaba645a52a389a8.pdf.php\",\"created_by\":\"1827\",\"created_at\":\"2026-11-30 17:22:41\"}','B6-5AC4EFC5-3324532 Koreksi',1827,'2026-11-30 17:22:41'),
(89,68,'create','{\"id_kelas\":498,\"tipe\":\"masuk_iuran\",\"id_siswa\":100672,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-3791A5B8-3325546 Iuran\"}',NULL,1900,'2026-11-30 17:24:27'),
(90,68,'delete','{\"id\":\"68\",\"id_kelas\":\"498\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100672\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-3791A5B8-3325546 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/2d5d8246521596310c910a1c1e3470d1.pdf.php\",\"created_by\":\"1900\",\"created_at\":\"2026-11-30 17:24:27\"}','B6-3791A5B8-3325546 Koreksi',1900,'2026-11-30 17:24:27'),
(93,71,'create','{\"id_kelas\":518,\"tipe\":\"masuk_iuran\",\"id_siswa\":100696,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-266F26F5-3326887 Iuran\"}',NULL,1975,'2026-11-30 17:26:37'),
(94,71,'delete','{\"id\":\"71\",\"id_kelas\":\"518\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100696\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-266F26F5-3326887 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/094a1fb93851a1bf0d37237f511131df.pdf.php\",\"created_by\":\"1975\",\"created_at\":\"2026-11-30 17:26:37\"}','B6-266F26F5-3326887 Koreksi',1975,'2026-11-30 17:26:37'),
(97,74,'create','{\"id_kelas\":538,\"tipe\":\"masuk_iuran\",\"id_siswa\":100720,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-7853B7AB-3337943 Iuran\"}',NULL,2050,'2026-11-30 17:51:50'),
(98,74,'delete','{\"id\":\"74\",\"id_kelas\":\"538\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100720\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-7853B7AB-3337943 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/f04e1b3a32f2830b1c96d90c7204c971.pdf.php\",\"created_by\":\"2050\",\"created_at\":\"2026-11-30 17:51:50\"}','B6-7853B7AB-3337943 Koreksi',2050,'2026-11-30 17:51:50'),
(101,77,'create','{\"id_kelas\":570,\"tipe\":\"masuk_iuran\",\"id_siswa\":100756,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-AA5850E5-3424059 Iuran\"}',NULL,2153,'2026-11-30 21:00:08'),
(102,77,'delete','{\"id\":\"77\",\"id_kelas\":\"570\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100756\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-AA5850E5-3424059 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/b37efd3c37470754160bd42969eeefdf.pdf.php\",\"created_by\":\"2153\",\"created_at\":\"2026-11-30 21:00:08\"}','B6-AA5850E5-3424059 Koreksi',2153,'2026-11-30 21:00:09'),
(105,80,'create','{\"id_kelas\":594,\"tipe\":\"masuk_iuran\",\"id_siswa\":100784,\"tanggal\":\"2026-11-30\",\"nominal\":5000,\"keterangan\":\"B6-F3B21CD6-3432802 Iuran\"}',NULL,2236,'2026-11-30 21:18:20'),
(106,80,'delete','{\"id\":\"80\",\"id_kelas\":\"594\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100784\",\"tanggal\":\"2026-11-30\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-F3B21CD6-3432802 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/eb302aaf8d90a7ef2edc174b4cfa0a31.pdf.php\",\"created_by\":\"2236\",\"created_at\":\"2026-11-30 21:18:20\"}','B6-F3B21CD6-3432802 Koreksi',2236,'2026-11-30 21:18:20'),
(109,83,'create','{\"id_kelas\":616,\"tipe\":\"masuk_iuran\",\"id_siswa\":100813,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-7119E911-3509822 Iuran\"}',NULL,2332,'2026-12-01 00:12:56'),
(110,83,'delete','{\"id\":\"83\",\"id_kelas\":\"616\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100813\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-7119E911-3509822 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/2b7f5204bfbba50f79d4bc0171c20716.pdf.php\",\"created_by\":\"2332\",\"created_at\":\"2026-12-01 00:12:56\"}','B6-7119E911-3509822 Koreksi',2332,'2026-12-01 00:12:56'),
(113,86,'create','{\"id_kelas\":638,\"tipe\":\"masuk_iuran\",\"id_siswa\":100839,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-FDDE80B2-3511048 Iuran\"}',NULL,2422,'2026-12-01 00:14:35'),
(114,86,'delete','{\"id\":\"86\",\"id_kelas\":\"638\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100839\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-FDDE80B2-3511048 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/6e338acb84a0ea0a08a46e0b2ea896e3.pdf.php\",\"created_by\":\"2422\",\"created_at\":\"2026-12-01 00:14:35\"}','B6-FDDE80B2-3511048 Koreksi',2422,'2026-12-01 00:14:36'),
(117,89,'create','{\"id_kelas\":664,\"tipe\":\"masuk_iuran\",\"id_siswa\":100869,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-156337AD-3513892 Iuran\"}',NULL,2533,'2026-12-01 00:18:09'),
(118,89,'delete','{\"id\":\"89\",\"id_kelas\":\"664\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100869\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-156337AD-3513892 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/d87ab3cd5ab11a07646dc5e1bb562f5f.pdf.php\",\"created_by\":\"2533\",\"created_at\":\"2026-12-01 00:18:09\"}','B6-156337AD-3513892 Koreksi',2533,'2026-12-01 00:18:09'),
(121,92,'create','{\"id_kelas\":702,\"tipe\":\"masuk_iuran\",\"id_siswa\":100909,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-D3797286-3549742 Iuran\"}',NULL,2678,'2026-12-01 01:15:41'),
(122,92,'delete','{\"id\":\"92\",\"id_kelas\":\"702\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100909\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-D3797286-3549742 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/db411d8f2eae9b89a5c1550bc2b43f6f.pdf.php\",\"created_by\":\"2678\",\"created_at\":\"2026-12-01 01:15:41\"}','B6-D3797286-3549742 Koreksi',2678,'2026-12-01 01:15:42'),
(125,95,'create','{\"id_kelas\":726,\"tipe\":\"masuk_iuran\",\"id_siswa\":100935,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-309992B7-3551305 Iuran\"}',NULL,2767,'2026-12-01 01:18:24'),
(126,95,'delete','{\"id\":\"95\",\"id_kelas\":\"726\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100935\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-309992B7-3551305 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/b62670935c03a2d21564f0872bef07d0.pdf.php\",\"created_by\":\"2767\",\"created_at\":\"2026-12-01 01:18:24\"}','B6-309992B7-3551305 Koreksi',2767,'2026-12-01 01:18:24'),
(129,98,'create','{\"id_kelas\":750,\"tipe\":\"masuk_iuran\",\"id_siswa\":100961,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-61BAD5AE-3565386 Iuran\"}',NULL,2856,'2026-12-01 01:48:08'),
(130,98,'delete','{\"id\":\"98\",\"id_kelas\":\"750\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"100961\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-61BAD5AE-3565386 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/35f1709cd500f3d056d329bcc46f2746.pdf.php\",\"created_by\":\"2856\",\"created_at\":\"2026-12-01 01:48:08\"}','B6-61BAD5AE-3565386 Koreksi',2856,'2026-12-01 01:48:08'),
(133,101,'create','{\"id_kelas\":1199,\"tipe\":\"masuk_iuran\",\"id_siswa\":101475,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-9441D334-3591760 Iuran\"}',NULL,3318,'2026-12-01 02:33:59'),
(134,101,'delete','{\"id\":\"101\",\"id_kelas\":\"1199\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"101475\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-9441D334-3591760 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/06f3731be10b5883ceef302ddff77fb0.pdf.php\",\"created_by\":\"3318\",\"created_at\":\"2026-12-01 02:33:59\"}','B6-9441D334-3591760 Koreksi',3318,'2026-12-01 02:33:59'),
(137,104,'create','{\"id_kelas\":1232,\"tipe\":\"masuk_iuran\",\"id_siswa\":101538,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-966A1627-3593424 Iuran\"}',NULL,3407,'2026-12-01 02:37:25'),
(138,104,'delete','{\"id\":\"104\",\"id_kelas\":\"1232\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"101538\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-966A1627-3593424 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/71b3590cc5b5db33b9aa584a0f6f1f7a.pdf.php\",\"created_by\":\"3407\",\"created_at\":\"2026-12-01 02:37:25\"}','B6-966A1627-3593424 Koreksi',3407,'2026-12-01 02:37:25'),
(141,107,'create','{\"id_kelas\":1265,\"tipe\":\"masuk_iuran\",\"id_siswa\":101601,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-C7BD603D-3594856 Iuran\"}',NULL,3496,'2026-12-01 02:40:13'),
(142,107,'delete','{\"id\":\"107\",\"id_kelas\":\"1265\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"101601\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-C7BD603D-3594856 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/caa6e8888eac952abb5c6f54c9df47f2.pdf.php\",\"created_by\":\"3496\",\"created_at\":\"2026-12-01 02:40:13\"}','B6-C7BD603D-3594856 Koreksi',3496,'2026-12-01 02:40:13'),
(145,110,'create','{\"id_kelas\":1380,\"tipe\":\"masuk_iuran\",\"id_siswa\":101936,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-38FAFE0C-3941275 Iuran\"}',NULL,3656,'2026-12-01 20:28:23'),
(146,110,'delete','{\"id\":\"110\",\"id_kelas\":\"1380\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"101936\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-38FAFE0C-3941275 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/fc4da345d1b4d19b658d82e21c252800.pdf.php\",\"created_by\":\"3656\",\"created_at\":\"2026-12-01 20:28:23\"}','B6-38FAFE0C-3941275 Koreksi',3656,'2026-12-01 20:28:23'),
(149,113,'create','{\"id_kelas\":1417,\"tipe\":\"masuk_iuran\",\"id_siswa\":101997,\"tanggal\":\"2026-12-01\",\"nominal\":5000,\"keterangan\":\"B6-E71A4581-3943910 Iuran\"}',NULL,3741,'2026-12-01 20:34:41'),
(150,113,'delete','{\"id\":\"113\",\"id_kelas\":\"1417\",\"id_tp\":\"7\",\"id_smt\":\"1\",\"tipe\":\"masuk_iuran\",\"id_siswa\":\"101997\",\"tanggal\":\"2026-12-01\",\"nominal\":\"5000.00\",\"keterangan\":\"B6-E71A4581-3943910 Iuran\",\"bukti_file\":\"application\\/cache\\/keuangan_private\\/kas-kelas\\/d61c749ed24d1ac912633a79776cf2d2.pdf.php\",\"created_by\":\"3741\",\"created_at\":\"2026-12-01 20:34:41\"}','B6-E71A4581-3943910 Koreksi',3741,'2026-12-01 20:34:41');
/*!40000 ALTER TABLE `keu_kas_kelas_audit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_kas_kelas_mutasi`
--

DROP TABLE IF EXISTS `keu_kas_kelas_mutasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_kas_kelas_mutasi` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_kelas` int(11) NOT NULL,
  `id_tp` int(11) DEFAULT NULL,
  `id_smt` int(11) DEFAULT NULL,
  `tipe` enum('masuk_iuran','masuk_lain','keluar') NOT NULL DEFAULT 'masuk_iuran',
  `id_siswa` int(11) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `nominal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `keterangan` varchar(255) NOT NULL,
  `bukti_file` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kkm_kelas` (`id_kelas`,`id_tp`,`id_smt`)
) ENGINE=InnoDB AUTO_INCREMENT=116 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_kas_kelas_mutasi`
--

LOCK TABLES `keu_kas_kelas_mutasi` WRITE;
/*!40000 ALTER TABLE `keu_kas_kelas_mutasi` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_kas_kelas_mutasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_keringanan`
--

DROP TABLE IF EXISTS `keu_keringanan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_keringanan` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `item_id` int(11) unsigned DEFAULT NULL,
  `id_tp` int(11) DEFAULT NULL,
  `tipe_potongan` enum('persen','nominal') NOT NULL DEFAULT 'persen',
  `nilai` decimal(14,2) NOT NULL DEFAULT 0.00,
  `alasan` varchar(180) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kk_siswa` (`id_siswa`),
  KEY `idx_kk_item` (`item_id`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_keringanan`
--

LOCK TABLES `keu_keringanan` WRITE;
/*!40000 ALTER TABLE `keu_keringanan` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_keringanan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_metode_bayar`
--

DROP TABLE IF EXISTS `keu_metode_bayar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_metode_bayar` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(30) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `tipe` enum('tunai','transfer','qris','ewallet','gateway') NOT NULL DEFAULT 'tunai',
  `nomor_tujuan` varchar(100) DEFAULT NULL,
  `atas_nama` varchar(120) DEFAULT NULL,
  `qris_image` varchar(255) DEFAULT NULL,
  `instruksi` text DEFAULT NULL,
  `tampil_di_ortu` tinyint(1) NOT NULL DEFAULT 1,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_keu_metode_kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_metode_bayar`
--

LOCK TABLES `keu_metode_bayar` WRITE;
/*!40000 ALTER TABLE `keu_metode_bayar` DISABLE KEYS */;
INSERT INTO `keu_metode_bayar` VALUES
(1,'TUNAI','Tunai (Loket Bendahara)','tunai','Loket Tata Usaha / Bendahara Sekolah','Bendahara Sekolah',NULL,'Pembayaran langsung secara tunai di ruang Tata Usaha / Bendahara pada jam kerja sekolah.',1,1,'2026-11-26 11:21:24'),
(2,'QRIS','QRIS Sekolah','qris','Scan QRIS Sekolah','Bendahara Sekolah',NULL,'Scan kode QRIS melalui aplikasi m-Banking atau E-Wallet (DANA/OVO/GoPay/ShopeePay), lalu unggah bukti pembayaran di Portal Orang Tua.',1,1,'2026-11-26 11:21:24'),
(3,'DANA','DANA (E-Wallet)','ewallet','','Bendahara Sekolah',NULL,'Transfer ke nomor DANA resmi sekolah lalu unggah tangkapan layar bukti transfer untuk verifikasi Bendahara.',1,1,'2026-11-26 11:21:24'),
(4,'TRANSFER','Transfer Bank','transfer','','Bendahara Sekolah',NULL,'Lakukan transfer ke rekening resmi sekolah dengan mencantumkan Nama Siswa & Kelas pada berita transfer, lalu unggah bukti bayar.',1,1,'2026-11-26 11:21:24');
/*!40000 ALTER TABLE `keu_metode_bayar` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_mutasi_saldo`
--

DROP TABLE IF EXISTS `keu_mutasi_saldo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_mutasi_saldo` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `transaksi_id` int(11) unsigned DEFAULT NULL,
  `tipe` enum('kredit_kelebihan','debit_pakai','debit_refund','koreksi_void') NOT NULL,
  `nominal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kms_siswa` (`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=129 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_mutasi_saldo`
--

LOCK TABLES `keu_mutasi_saldo` WRITE;
/*!40000 ALTER TABLE `keu_mutasi_saldo` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_mutasi_saldo` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=251 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_payroll_audit`
--

LOCK TABLES `keu_payroll_audit` WRITE;
/*!40000 ALTER TABLE `keu_payroll_audit` DISABLE KEYS */;
INSERT INTO `keu_payroll_audit` VALUES
(3,2,'delete','{\"id\":\"2\",\"bulan\":\"2099-01\",\"id_pegawai\":\"385\",\"nama_pegawai\":\"B6-C5917746-2821787 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"608\",\"created_at\":\"2026-11-29 20:48:42\"}','B6-C5917746-2821787 Hapus draft',608,'2026-11-29 20:48:43'),
(6,5,'delete','{\"id\":\"5\",\"bulan\":\"2099-01\",\"id_pegawai\":\"388\",\"nama_pegawai\":\"B6-68595F71-2822844 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"614\",\"created_at\":\"2026-11-29 20:50:36\"}','B6-68595F71-2822844 Hapus draft',614,'2026-11-29 20:50:36'),
(9,8,'delete','{\"id\":\"8\",\"bulan\":\"2099-01\",\"id_pegawai\":\"391\",\"nama_pegawai\":\"B6-11BCB235-2823428 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"620\",\"created_at\":\"2026-11-29 20:51:42\"}','B6-11BCB235-2823428 Hapus draft',620,'2026-11-29 20:51:42'),
(11,11,'generate',NULL,NULL,626,'2026-11-29 21:34:16'),
(15,11,'delete','{\"id\":\"11\",\"bulan\":\"2099-01\",\"id_pegawai\":\"394\",\"nama_pegawai\":\"B6-92CCD1EE-2843047 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"626\",\"created_at\":\"2026-11-29 21:34:16\"}','B6-92CCD1EE-2843047 Hapus draft',626,'2026-11-29 21:34:16'),
(17,14,'generate',NULL,NULL,632,'2026-11-29 22:07:55'),
(21,14,'delete','{\"id\":\"14\",\"bulan\":\"2099-01\",\"id_pegawai\":\"397\",\"nama_pegawai\":\"B6-59D2A06D-2859471 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"632\",\"created_at\":\"2026-11-29 22:07:55\"}','B6-59D2A06D-2859471 Hapus draft',632,'2026-11-29 22:07:55'),
(23,17,'generate',NULL,NULL,638,'2026-11-29 22:08:33'),
(27,17,'delete','{\"id\":\"17\",\"bulan\":\"2099-01\",\"id_pegawai\":\"400\",\"nama_pegawai\":\"B6-06F9F54E-2859833 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"638\",\"created_at\":\"2026-11-29 22:08:33\"}','B6-06F9F54E-2859833 Hapus draft',638,'2026-11-29 22:08:34'),
(29,20,'generate',NULL,NULL,644,'2026-11-29 22:08:51'),
(33,20,'delete','{\"id\":\"20\",\"bulan\":\"2099-01\",\"id_pegawai\":\"403\",\"nama_pegawai\":\"B6-880A1E81-2860001 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"644\",\"created_at\":\"2026-11-29 22:08:51\"}','B6-880A1E81-2860001 Hapus draft',644,'2026-11-29 22:08:51'),
(35,23,'generate',NULL,NULL,650,'2026-11-29 22:10:39'),
(39,23,'delete','{\"id\":\"23\",\"bulan\":\"2099-01\",\"id_pegawai\":\"406\",\"nama_pegawai\":\"B6-A1E76D49-2861034 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"650\",\"created_at\":\"2026-11-29 22:10:39\"}','B6-A1E76D49-2861034 Hapus draft',650,'2026-11-29 22:10:39'),
(41,26,'generate',NULL,NULL,656,'2026-11-29 22:13:04'),
(45,26,'delete','{\"id\":\"26\",\"bulan\":\"2099-01\",\"id_pegawai\":\"409\",\"nama_pegawai\":\"B6-CCBB22F0-2862602 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"656\",\"created_at\":\"2026-11-29 22:13:04\"}','B6-CCBB22F0-2862602 Hapus draft',656,'2026-11-29 22:13:04'),
(47,29,'generate',NULL,NULL,689,'2026-11-29 22:13:49'),
(51,29,'delete','{\"id\":\"29\",\"bulan\":\"2099-01\",\"id_pegawai\":\"429\",\"nama_pegawai\":\"B6-5985AD48-2863182 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"689\",\"created_at\":\"2026-11-29 22:13:49\"}','B6-5985AD48-2863182 Hapus draft',689,'2026-11-29 22:13:49'),
(53,32,'generate',NULL,NULL,756,'2026-11-29 23:03:54'),
(57,32,'delete','{\"id\":\"32\",\"bulan\":\"2099-01\",\"id_pegawai\":\"470\",\"nama_pegawai\":\"B6-37917057-2887107 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"756\",\"created_at\":\"2026-11-29 23:03:54\"}','B6-37917057-2887107 Hapus draft',756,'2026-11-29 23:03:55'),
(59,35,'generate',NULL,NULL,919,'2026-11-30 05:24:44'),
(63,35,'delete','{\"id\":\"35\",\"bulan\":\"2099-01\",\"id_pegawai\":\"568\",\"nama_pegawai\":\"B6-4B1F7E67-3014440 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"919\",\"created_at\":\"2026-11-30 05:24:44\"}','B6-4B1F7E67-3014440 Hapus draft',919,'2026-11-30 05:24:45'),
(65,38,'generate',NULL,NULL,1006,'2026-11-30 05:44:12'),
(69,38,'delete','{\"id\":\"38\",\"bulan\":\"2099-01\",\"id_pegawai\":\"621\",\"nama_pegawai\":\"B6-CE5CDA58-3024753 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1006\",\"created_at\":\"2026-11-30 05:44:12\"}','B6-CE5CDA58-3024753 Hapus draft',1006,'2026-11-30 05:44:13'),
(71,43,'generate',NULL,NULL,1076,'2026-11-30 06:16:21'),
(75,43,'delete','{\"id\":\"43\",\"bulan\":\"2099-01\",\"id_pegawai\":\"663\",\"nama_pegawai\":\"B6-2C50CA3A-3041781 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1076\",\"created_at\":\"2026-11-30 06:16:21\"}','B6-2C50CA3A-3041781 Hapus draft',1076,'2026-11-30 06:16:21'),
(77,49,'generate',NULL,NULL,1147,'2026-11-30 06:37:46'),
(81,49,'delete','{\"id\":\"49\",\"bulan\":\"2099-01\",\"id_pegawai\":\"704\",\"nama_pegawai\":\"B6-5EF10DD0-3053231 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1147\",\"created_at\":\"2026-11-30 06:37:46\"}','B6-5EF10DD0-3053231 Hapus draft',1147,'2026-11-30 06:37:46'),
(83,54,'generate',NULL,NULL,1214,'2026-11-30 06:39:20'),
(87,54,'delete','{\"id\":\"54\",\"bulan\":\"2099-01\",\"id_pegawai\":\"743\",\"nama_pegawai\":\"B6-6E05DADD-3054339 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1214\",\"created_at\":\"2026-11-30 06:39:20\"}','B6-6E05DADD-3054339 Hapus draft',1214,'2026-11-30 06:39:20'),
(89,58,'generate',NULL,NULL,1321,'2026-11-30 07:40:37'),
(93,58,'delete','{\"id\":\"58\",\"bulan\":\"2099-01\",\"id_pegawai\":\"807\",\"nama_pegawai\":\"B6-D16BD4CA-3084020 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1321\",\"created_at\":\"2026-11-30 07:40:37\"}','B6-D16BD4CA-3084020 Hapus draft',1321,'2026-11-30 07:40:37'),
(95,62,'generate',NULL,NULL,1393,'2026-11-30 11:16:03'),
(99,62,'delete','{\"id\":\"62\",\"bulan\":\"2099-01\",\"id_pegawai\":\"850\",\"nama_pegawai\":\"B6-645ACF6B-3159453 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1393\",\"created_at\":\"2026-11-30 11:16:03\"}','B6-645ACF6B-3159453 Hapus draft',1393,'2026-11-30 11:16:03'),
(101,66,'generate',NULL,NULL,1500,'2026-11-30 12:24:10'),
(105,66,'delete','{\"id\":\"66\",\"bulan\":\"2099-01\",\"id_pegawai\":\"890\",\"nama_pegawai\":\"B6-27E5739B-3191588 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1500\",\"created_at\":\"2026-11-30 12:24:10\"}','B6-27E5739B-3191588 Hapus draft',1500,'2026-11-30 12:24:10'),
(107,70,'generate',NULL,NULL,1587,'2026-11-30 12:43:30'),
(111,70,'delete','{\"id\":\"70\",\"bulan\":\"2099-01\",\"id_pegawai\":\"933\",\"nama_pegawai\":\"B6-70325EE3-3200537 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1587\",\"created_at\":\"2026-11-30 12:43:30\"}','B6-70325EE3-3200537 Hapus draft',1587,'2026-11-30 12:43:30'),
(113,74,'generate',NULL,NULL,1674,'2026-11-30 12:50:46'),
(117,74,'delete','{\"id\":\"74\",\"bulan\":\"2099-01\",\"id_pegawai\":\"973\",\"nama_pegawai\":\"B6-53565B5E-3204570 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1674\",\"created_at\":\"2026-11-30 12:50:46\"}','B6-53565B5E-3204570 Hapus draft',1674,'2026-11-30 12:50:46'),
(119,78,'generate',NULL,NULL,1749,'2026-11-30 13:52:25'),
(123,78,'delete','{\"id\":\"78\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1013\",\"nama_pegawai\":\"B6-B251C425-3231939 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1749\",\"created_at\":\"2026-11-30 13:52:25\"}','B6-B251C425-3231939 Hapus draft',1749,'2026-11-30 13:52:25'),
(125,82,'generate',NULL,NULL,1830,'2026-11-30 17:22:42'),
(129,82,'delete','{\"id\":\"82\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1063\",\"nama_pegawai\":\"B6-5AC4EFC5-3324532 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1830\",\"created_at\":\"2026-11-30 17:22:42\"}','B6-5AC4EFC5-3324532 Hapus draft',1830,'2026-11-30 17:22:42'),
(131,86,'generate',NULL,NULL,1903,'2026-11-30 17:24:27'),
(135,86,'delete','{\"id\":\"86\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1105\",\"nama_pegawai\":\"B6-3791A5B8-3325546 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1903\",\"created_at\":\"2026-11-30 17:24:27\"}','B6-3791A5B8-3325546 Hapus draft',1903,'2026-11-30 17:24:27'),
(137,90,'generate',NULL,NULL,1978,'2026-11-30 17:26:38'),
(141,90,'delete','{\"id\":\"90\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1149\",\"nama_pegawai\":\"B6-266F26F5-3326887 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"1978\",\"created_at\":\"2026-11-30 17:26:38\"}','B6-266F26F5-3326887 Hapus draft',1978,'2026-11-30 17:26:38'),
(143,94,'generate',NULL,NULL,2053,'2026-11-30 17:51:50'),
(147,94,'delete','{\"id\":\"94\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1193\",\"nama_pegawai\":\"B6-7853B7AB-3337943 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2053\",\"created_at\":\"2026-11-30 17:51:50\"}','B6-7853B7AB-3337943 Hapus draft',2053,'2026-11-30 17:51:50'),
(149,98,'generate',NULL,NULL,2156,'2026-11-30 21:00:09'),
(153,98,'delete','{\"id\":\"98\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1243\",\"nama_pegawai\":\"B6-AA5850E5-3424059 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2156\",\"created_at\":\"2026-11-30 21:00:09\"}','B6-AA5850E5-3424059 Hapus draft',2156,'2026-11-30 21:00:09'),
(155,102,'generate',NULL,NULL,2239,'2026-11-30 21:18:20'),
(159,102,'delete','{\"id\":\"102\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1287\",\"nama_pegawai\":\"B6-F3B21CD6-3432802 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2239\",\"created_at\":\"2026-11-30 21:18:20\"}','B6-F3B21CD6-3432802 Hapus draft',2239,'2026-11-30 21:18:20'),
(161,106,'generate',NULL,NULL,2335,'2026-12-01 00:12:56'),
(165,106,'delete','{\"id\":\"106\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1330\",\"nama_pegawai\":\"B6-7119E911-3509822 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2335\",\"created_at\":\"2026-12-01 00:12:56\"}','B6-7119E911-3509822 Hapus draft',2335,'2026-12-01 00:12:56'),
(167,110,'generate',NULL,NULL,2425,'2026-12-01 00:14:36'),
(171,110,'delete','{\"id\":\"110\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1373\",\"nama_pegawai\":\"B6-FDDE80B2-3511048 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2425\",\"created_at\":\"2026-12-01 00:14:36\"}','B6-FDDE80B2-3511048 Hapus draft',2425,'2026-12-01 00:14:36'),
(173,114,'generate',NULL,NULL,2536,'2026-12-01 00:18:09'),
(177,114,'delete','{\"id\":\"114\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1416\",\"nama_pegawai\":\"B6-156337AD-3513892 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2536\",\"created_at\":\"2026-12-01 00:18:09\"}','B6-156337AD-3513892 Hapus draft',2536,'2026-12-01 00:18:09'),
(179,118,'generate',NULL,NULL,2681,'2026-12-01 01:15:42'),
(183,118,'delete','{\"id\":\"118\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1472\",\"nama_pegawai\":\"B6-D3797286-3549742 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2681\",\"created_at\":\"2026-12-01 01:15:42\"}','B6-D3797286-3549742 Hapus draft',2681,'2026-12-01 01:15:42'),
(185,122,'generate',NULL,NULL,2770,'2026-12-01 01:18:24'),
(189,122,'delete','{\"id\":\"122\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1516\",\"nama_pegawai\":\"B6-309992B7-3551305 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2770\",\"created_at\":\"2026-12-01 01:18:24\"}','B6-309992B7-3551305 Hapus draft',2770,'2026-12-01 01:18:24'),
(191,126,'generate',NULL,NULL,2859,'2026-12-01 01:48:08'),
(195,126,'delete','{\"id\":\"126\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1560\",\"nama_pegawai\":\"B6-61BAD5AE-3565386 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2859\",\"created_at\":\"2026-12-01 01:48:08\"}','B6-61BAD5AE-3565386 Hapus draft',2859,'2026-12-01 01:48:08'),
(197,130,'generate',NULL,NULL,2945,'2026-12-01 02:18:30'),
(201,130,'delete','{\"id\":\"130\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1625\",\"nama_pegawai\":\"B6-1EED3122-3583745 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"2945\",\"created_at\":\"2026-12-01 02:18:30\"}','B6-1EED3122-3583745 Hapus draft',2945,'2026-12-01 02:18:30'),
(203,134,'generate',NULL,NULL,3040,'2026-12-01 02:21:38'),
(207,134,'delete','{\"id\":\"134\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1683\",\"nama_pegawai\":\"B6-A94B9513-3584982 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"3040\",\"created_at\":\"2026-12-01 02:21:38\"}','B6-A94B9513-3584982 Hapus draft',3040,'2026-12-01 02:21:38'),
(209,138,'generate',NULL,NULL,3140,'2026-12-01 02:29:41'),
(213,138,'delete','{\"id\":\"138\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1737\",\"nama_pegawai\":\"B6-F9BF2C9A-3589526 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"3140\",\"created_at\":\"2026-12-01 02:29:41\"}','B6-F9BF2C9A-3589526 Hapus draft',3140,'2026-12-01 02:29:41'),
(215,142,'generate',NULL,NULL,3231,'2026-12-01 02:30:54'),
(219,142,'delete','{\"id\":\"142\",\"bulan\":\"2099-01\",\"id_pegawai\":\"1788\",\"nama_pegawai\":\"B6-EE82C523-3590156 kepsek\",\"jabatan\":\"GTK\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"3231\",\"created_at\":\"2026-12-01 02:30:54\"}','B6-EE82C523-3590156 Hapus draft',3231,'2026-12-01 02:30:54'),
(224,148,'generate',NULL,NULL,3410,'2026-12-01 02:37:25'),
(227,148,'delete','{\"id\":\"148\",\"bulan\":\"2099-01\",\"id_pegawai\":\"204\",\"nama_pegawai\":\"Baseline Guru\",\"jabatan\":\"Guru Mata Pelajaran\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"3410\",\"created_at\":\"2026-12-01 02:37:25\"}','B6-966A1627-3593424 Hapus draft',3410,'2026-12-01 02:37:25'),
(229,151,'generate',NULL,NULL,3499,'2026-12-01 02:40:13'),
(233,151,'delete','{\"id\":\"151\",\"bulan\":\"2099-01\",\"id_pegawai\":\"204\",\"nama_pegawai\":\"Baseline Guru\",\"jabatan\":\"Guru Mata Pelajaran\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"3499\",\"created_at\":\"2026-12-01 02:40:13\"}','B6-C7BD603D-3594856 Hapus draft',3499,'2026-12-01 02:40:13'),
(235,155,'generate',NULL,NULL,3659,'2026-12-01 20:28:23'),
(241,155,'delete','{\"id\":\"155\",\"bulan\":\"2099-01\",\"id_pegawai\":\"204\",\"nama_pegawai\":\"Baseline Guru\",\"jabatan\":\"Guru Mata Pelajaran\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"3659\",\"created_at\":\"2026-12-01 20:28:23\"}','B6-38FAFE0C-3941275 Hapus draft',3659,'2026-12-01 20:28:23'),
(243,163,'generate',NULL,NULL,3744,'2026-12-01 20:34:41'),
(250,163,'delete','{\"id\":\"163\",\"bulan\":\"2099-01\",\"id_pegawai\":\"204\",\"nama_pegawai\":\"Baseline Guru\",\"jabatan\":\"Guru Mata Pelajaran\",\"gaji_pokok\":\"0\",\"tunjangan_jabatan\":\"0\",\"honor_mengajar\":\"0\",\"potongan\":\"0\",\"total_bersih\":\"0\",\"status_bayar\":\"draft\",\"tanggal_bayar\":null,\"catatan\":null,\"created_by\":\"3744\",\"created_at\":\"2026-12-01 20:34:41\"}','B6-E71A4581-3943910 Hapus draft',3744,'2026-12-01 20:34:41');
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
) ENGINE=InnoDB AUTO_INCREMENT=169 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_payroll_slip`
--

LOCK TABLES `keu_payroll_slip` WRITE;
/*!40000 ALTER TABLE `keu_payroll_slip` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_payroll_slip` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_pos_item`
--

DROP TABLE IF EXISTS `keu_pos_item`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_pos_item` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(30) NOT NULL,
  `nama` varchar(160) NOT NULL,
  `jenis_periode` enum('mingguan','bulanan','tahunan','sekali_bayar','bebas') NOT NULL DEFAULT 'bulanan',
  `sifat_tagihan` enum('wajib','sukarela') NOT NULL DEFAULT 'wajib',
  `nominal_default` decimal(14,2) NOT NULL DEFAULT 0.00,
  `jatuh_tempo_hari` tinyint(2) unsigned NOT NULL DEFAULT 10,
  `boleh_cicil` tinyint(1) NOT NULL DEFAULT 1,
  `keterangan` text DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_keu_item_kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=112 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_pos_item`
--

LOCK TABLES `keu_pos_item` WRITE;
/*!40000 ALTER TABLE `keu_pos_item` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_pos_item` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_pos_tarif_kelas`
--

DROP TABLE IF EXISTS `keu_pos_tarif_kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_pos_tarif_kelas` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `item_id` int(11) unsigned NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `nominal` decimal(14,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_item_kelas` (`item_id`,`id_kelas`)
) ENGINE=InnoDB AUTO_INCREMENT=85 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_pos_tarif_kelas`
--

LOCK TABLES `keu_pos_tarif_kelas` WRITE;
/*!40000 ALTER TABLE `keu_pos_tarif_kelas` DISABLE KEYS */;
INSERT INTO `keu_pos_tarif_kelas` VALUES
(1,2,88,120000.00),
(2,2,89,90000.00),
(3,3,90,120000.00),
(4,3,91,90000.00),
(5,4,92,120000.00),
(6,4,93,90000.00),
(7,5,94,120000.00),
(8,5,95,90000.00),
(9,6,96,120000.00),
(10,6,97,90000.00),
(11,7,98,120000.00),
(12,7,99,90000.00),
(13,8,100,120000.00),
(14,8,101,90000.00),
(15,9,102,120000.00),
(16,9,103,90000.00),
(17,10,110,120000.00),
(18,10,111,90000.00),
(19,11,126,120000.00),
(20,11,127,90000.00),
(21,12,186,120000.00),
(22,12,187,90000.00),
(23,13,214,120000.00),
(24,13,215,90000.00),
(25,14,234,120000.00),
(26,14,235,90000.00),
(27,15,253,120000.00),
(28,15,254,90000.00),
(29,16,270,120000.00),
(30,16,271,90000.00),
(31,17,303,120000.00),
(32,17,304,90000.00),
(33,18,322,120000.00),
(34,18,323,90000.00),
(35,27,372,120000.00),
(36,27,373,90000.00),
(37,32,403,120000.00),
(38,32,404,90000.00),
(39,38,435,120000.00),
(40,38,436,90000.00),
(41,41,458,120000.00),
(42,41,459,90000.00),
(43,43,478,120000.00),
(44,43,479,90000.00),
(45,45,498,120000.00),
(46,45,499,90000.00),
(47,47,518,120000.00),
(48,47,519,90000.00),
(49,49,538,120000.00),
(50,49,539,90000.00),
(51,51,570,120000.00),
(52,51,571,90000.00),
(53,53,594,120000.00),
(54,53,595,90000.00),
(55,55,616,120000.00),
(56,55,617,90000.00),
(57,57,638,120000.00),
(58,57,639,90000.00),
(59,59,664,120000.00),
(60,59,665,90000.00),
(61,72,702,120000.00),
(62,72,703,90000.00),
(63,75,726,120000.00),
(64,75,727,90000.00),
(65,78,750,120000.00),
(66,78,751,90000.00),
(67,81,1039,120000.00),
(68,81,1040,90000.00),
(69,84,1081,120000.00),
(70,84,1082,90000.00),
(71,88,1119,120000.00),
(72,88,1120,90000.00),
(73,91,1154,120000.00),
(74,91,1155,90000.00),
(75,94,1199,120000.00),
(76,94,1200,90000.00),
(77,97,1232,120000.00),
(78,97,1233,90000.00),
(79,100,1265,120000.00),
(80,100,1266,90000.00),
(81,106,1380,120000.00),
(82,106,1381,90000.00),
(83,109,1417,120000.00),
(84,109,1418,90000.00);
/*!40000 ALTER TABLE `keu_pos_tarif_kelas` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_rkas_anggaran`
--

LOCK TABLES `keu_rkas_anggaran` WRITE;
/*!40000 ALTER TABLE `keu_rkas_anggaran` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_rkas_anggaran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_saldo_deposit`
--

DROP TABLE IF EXISTS `keu_saldo_deposit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_saldo_deposit` (
  `id_siswa` int(11) NOT NULL,
  `saldo` decimal(14,2) NOT NULL DEFAULT 0.00,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id_siswa`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_saldo_deposit`
--

LOCK TABLES `keu_saldo_deposit` WRITE;
/*!40000 ALTER TABLE `keu_saldo_deposit` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_saldo_deposit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_tagihan`
--

DROP TABLE IF EXISTS `keu_tagihan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_tagihan` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `kode_tagihan` varchar(40) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_tp` int(11) DEFAULT NULL,
  `id_smt` int(11) DEFAULT NULL,
  `item_id` int(11) unsigned NOT NULL,
  `periode_key` varchar(40) NOT NULL,
  `periode_label` varchar(80) NOT NULL,
  `nominal_awal` decimal(14,2) NOT NULL DEFAULT 0.00,
  `potongan` decimal(14,2) NOT NULL DEFAULT 0.00,
  `nominal_netto` decimal(14,2) NOT NULL DEFAULT 0.00,
  `total_terbayar` decimal(14,2) NOT NULL DEFAULT 0.00,
  `jatuh_tempo` date DEFAULT NULL,
  `status` enum('belum_bayar','cicil','lunas','bebas') NOT NULL DEFAULT 'belum_bayar',
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tagihan_siswa_item_periode` (`id_siswa`,`item_id`,`periode_key`),
  KEY `idx_kt_status` (`status`),
  KEY `idx_kt_tp_smt` (`id_tp`,`id_smt`),
  KEY `idx_kt_kelas` (`id_kelas`)
) ENGINE=InnoDB AUTO_INCREMENT=152 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_tagihan`
--

LOCK TABLES `keu_tagihan` WRITE;
/*!40000 ALTER TABLE `keu_tagihan` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_tagihan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `keu_transaksi`
--

DROP TABLE IF EXISTS `keu_transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keu_transaksi` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `no_kwitansi` varchar(50) NOT NULL,
  `batch_ref` varchar(40) DEFAULT NULL,
  `tagihan_id` int(11) unsigned DEFAULT NULL,
  `item_id` int(11) unsigned NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_tp` int(11) DEFAULT NULL,
  `id_smt` int(11) DEFAULT NULL,
  `metode_id` int(11) unsigned NOT NULL,
  `tanggal_bayar` datetime NOT NULL,
  `nominal_bayar` decimal(14,2) NOT NULL DEFAULT 0.00,
  `nominal_diterapkan` decimal(14,2) NOT NULL DEFAULT 0.00,
  `nominal_kelebihan` decimal(14,2) NOT NULL DEFAULT 0.00,
  `pakai_deposit` decimal(14,2) NOT NULL DEFAULT 0.00,
  `sumber` enum('loket','orangtua','gateway') NOT NULL DEFAULT 'loket',
  `bukti_file` varchar(255) DEFAULT NULL,
  `gateway_ref` varchar(120) DEFAULT NULL,
  `gateway_status` varchar(40) DEFAULT NULL,
  `status` enum('menunggu_verifikasi','sah','ditolak','void') NOT NULL DEFAULT 'sah',
  `catatan` text DEFAULT NULL,
  `void_reason` varchar(255) DEFAULT NULL,
  `void_by` int(10) unsigned DEFAULT NULL,
  `void_at` datetime DEFAULT NULL,
  `created_by` int(10) unsigned NOT NULL,
  `verified_by` int(10) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_no_kwitansi` (`no_kwitansi`),
  KEY `idx_ktx_siswa` (`id_siswa`),
  KEY `idx_ktx_tagihan` (`tagihan_id`),
  KEY `idx_ktx_status` (`status`),
  KEY `idx_ktx_tgl` (`tanggal_bayar`),
  KEY `idx_batch_ref` (`batch_ref`)
) ENGINE=InnoDB AUTO_INCREMENT=331 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keu_transaksi`
--

LOCK TABLES `keu_transaksi` WRITE;
/*!40000 ALTER TABLE `keu_transaksi` DISABLE KEYS */;
/*!40000 ALTER TABLE `keu_transaksi` ENABLE KEYS */;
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
  KEY `idx_kur_bab_urut` (`dokumen_id`,`urutan`)
) ENGINE=InnoDB AUTO_INCREMENT=92 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_bab_narasi`
--

LOCK TABLES `kurikulum_bab_narasi` WRITE;
/*!40000 ALTER TABLE `kurikulum_bab_narasi` DISABLE KEYS */;
INSERT INTO `kurikulum_bab_narasi` VALUES
(1,1,1,'1.1','Analisis Karakteristik Peserta Didik, Pendidik, dan Tenaga Kependidikan',1,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(2,1,1,'1.2','Analisis Konteks Sosial, Budaya, Geografis, dan Kemitraan Satuan Pendidikan',2,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(3,1,1,'1.3','Analisis SWOT, Kekhasan, dan Fokus Pengembangan Tahun Berjalan',3,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(4,1,2,'2.1','Visi Satuan Pendidikan',4,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(5,1,2,'2.2','Misi Satuan Pendidikan',5,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(6,1,2,'2.3','Tujuan Satuan Pendidikan (Terintegrasi 8 Dimensi Profil Lulusan)',6,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(7,1,3,'3.1','Pengorganisasian Pembelajaran Intrakurikuler & Muatan Lokal',7,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(8,1,3,'3.2','Pengorganisasian Kokurikuler (Penguatan 8 Dimensi Profil Lulusan)',8,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(9,1,3,'3.3','Pengorganisasian Ekstrakurikuler dan Pembiasaan Karakter',9,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(10,1,4,'4.1','Perencanaan Pembelajaran Ruang Lingkup Satuan Pendidikan (CP, TP, ATP & Deep Learning)',10,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(11,1,4,'4.2','Perencanaan Pembelajaran Ruang Lingkup Kelas, Asesmen, dan KKTP',11,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(12,1,4,'4.3','Kriteria Kenaikan Kelas, Kelulusan, dan Mutasi Peserta Didik',12,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(13,1,5,'5.1','Pendampingan, Supervisi, Evaluasi Kurikulum, dan Pengembangan Profesional',13,'','kosong',NULL,'2026-11-26 11:25:09','2026-11-26 11:25:09'),
(56,3,1,'1.1','Analisis Karakteristik Peserta Didik, Pendidik, dan Tenaga Kependidikan',1,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(57,3,1,'1.2','Analisis Konteks Sosial, Budaya, Geografis, dan Kemitraan Madrasah',2,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(58,3,1,'1.3','Analisis SWOT, Kekhasan, dan Fokus Pengembangan Tahun Berjalan',3,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(59,3,2,'2.1','Visi Madrasah',4,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(60,3,2,'2.2','Misi Madrasah',5,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(61,3,2,'2.3','Tujuan Madrasah (Terintegrasi 8 Dimensi Profil Lulusan & Panca Cinta KBC)',6,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(62,3,3,'3.1','Pengorganisasian Pembelajaran Intrakurikuler & Muatan Lokal',7,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(63,3,3,'3.2','Pengorganisasian Kokurikuler (8 Dimensi Profil Lulusan & Kurikulum Berbasis Cinta)',8,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(64,3,3,'3.3','Pengorganisasian Ekstrakurikuler dan Pembiasaan Karakter',9,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(65,3,4,'4.1','Perencanaan Pembelajaran Ruang Lingkup Madrasah (CP, TP, ATP & Deep Learning)',10,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(66,3,4,'4.2','Perencanaan Pembelajaran Ruang Lingkup Kelas, Asesmen, dan KKTP',11,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(67,3,4,'4.3','Kriteria Kenaikan Kelas, Kelulusan, dan Mutasi Peserta Didik',12,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(68,3,5,'5.1','Pendampingan, Supervisi, Evaluasi Kurikulum, dan Pengembangan Profesional',13,'','kosong',NULL,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(70,4,1,'1.1','Analisis Karakteristik Peserta Didik, Pendidik, dan Tenaga Kependidikan',1,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(71,4,1,'1.2','Analisis Konteks Sosial, Budaya, Geografis, dan Kemitraan Madrasah',2,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(72,4,1,'1.3','Analisis SWOT, Kekhasan, dan Fokus Pengembangan Tahun Berjalan',3,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(73,4,2,'2.1','Visi Madrasah',4,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(74,4,2,'2.2','Misi Madrasah',5,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(75,4,2,'2.3','Tujuan Madrasah (Terintegrasi 8 Dimensi Profil Lulusan & Panca Cinta KBC)',6,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(76,4,3,'3.1','Pengorganisasian Pembelajaran Intrakurikuler & Muatan Lokal',7,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(77,4,3,'3.2','Pengorganisasian Kokurikuler (8 Dimensi Profil Lulusan & Kurikulum Berbasis Cinta)',8,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(78,4,3,'3.3','Pengorganisasian Ekstrakurikuler dan Pembiasaan Karakter',9,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(79,4,4,'4.1','Perencanaan Pembelajaran Ruang Lingkup Madrasah (CP, TP, ATP & Deep Learning)',10,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(80,4,4,'4.2','Perencanaan Pembelajaran Ruang Lingkup Kelas, Asesmen, dan KKTP',11,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(81,4,4,'4.3','Kriteria Kenaikan Kelas, Kelulusan, dan Mutasi Peserta Didik',12,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(82,4,5,'5.1','Pendampingan, Supervisi, Evaluasi Kurikulum, dan Pengembangan Profesional',13,'','kosong',NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41');
/*!40000 ALTER TABLE `kurikulum_bab_narasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_cp_bank`
--

DROP TABLE IF EXISTS `kurikulum_cp_bank`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_cp_bank` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sumber_regulasi` enum('BSKAP_046_2025','PENDIS_9941_2025') NOT NULL DEFAULT 'BSKAP_046_2025',
  `id_mapel` int(11) NOT NULL,
  `fase` enum('A','B','C','D','E','F') NOT NULL DEFAULT 'E',
  `kode_cp` varchar(40) DEFAULT NULL,
  `elemen` varchar(150) NOT NULL,
  `narasi_cp` text NOT NULL,
  `insersi_kbc` varchar(255) DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sumber_mapel_fase` (`sumber_regulasi`,`id_mapel`,`fase`)
) ENGINE=InnoDB AUTO_INCREMENT=46 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_cp_bank`
--

LOCK TABLES `kurikulum_cp_bank` WRITE;
/*!40000 ALTER TABLE `kurikulum_cp_bank` DISABLE KEYS */;
INSERT INTO `kurikulum_cp_bank` VALUES
(1,'BSKAP_046_2025',32,'E','CP-INF-E-01','Berpikir Komputasional (BK)','Pada akhir fase E, peserta didik mampu memahami strategi algoritmik standar untuk memodelkan persoalan sehari-hari dengan data diskrit bervolume besar, serta mengimplementasikannya dalam algoritma pencarian (searching) dan pengurutan (sorting) secara kritis dan kolaboratif.','Menumbuhkan ketelitian bernalar, kejujuran ilmiah, dan empati dalam pemecahan masalah.',1,'2026-11-28 18:45:04','2026-11-28 18:45:04'),
(2,'BSKAP_046_2025',32,'E','CP-INF-E-02','Analisis Data (AD)','Pada akhir fase E, peserta didik mampu memanfaatkan perkakas komputasi untuk mengoleksi, membersihkan, dan menganalisis data terstruktur bervolume besar, serta memvisualisasikan insight data untuk pengambilan keputusan yang bertanggung jawab.','Pemanfaatan data secara beretika, menjaga privasi sesama, dan kemanfaatan sosial.',1,'2026-11-28 18:45:04','2026-11-28 18:45:04'),
(3,'BSKAP_046_2025',32,'E','CP-INF-E-03','Algoritma dan Pemrograman (AP)','Pada akhir fase E, peserta didik mampu merancang, membaca, dan mengembangkan program modular dalam bahasa pemrograman prosedural yang modular dan terstruktur, serta melakukan debugging untuk memvalidasi kebenaran kode.','Mengembangkan ketekunan, etika pemrograman terbuka, dan apresiasi karya cipta.',1,'2026-11-28 18:45:04','2026-11-28 18:45:04'),
(4,'BSKAP_046_2025',6,'E','CP-BIND-E-01','Membaca dan Memirsa','Pada akhir fase E, peserta didik mampu mengevaluasi informasi berupa gagasan, pikiran, pandangan, atau pesan dari berbagai jenis teks (deskripsi, laporan, eksposisi, eksplanasi, instruksi) untuk menemukan makna tersurat dan tersirat secara kritis dan reflektif.','Santun berbahasa, menghargai keberagaman cara pandang, dan literasi yang mencerahkan.',1,'2026-11-28 18:45:04','2026-11-28 18:45:04'),
(5,'BSKAP_046_2025',8,'E','CP-MTK-E-01','Aljabar dan Fungsi','Pada akhir fase E, peserta didik mampu menyelesaikan masalah kontekstual yang berkaitan dengan sistem persamaan linear tiga variabel, sistem pertidaksamaan linear dua variabel, serta fungsi kuadrat dan eksponensial secara analitis.','Ketelitian, rasa syukur atas keteraturan ciptaan alam semesta melalui matematika.',1,'2026-11-28 18:45:04','2026-11-28 18:45:04'),
(6,'PENDIS_9941_2025',1,'E','CP-QH-E-01','Pemahaman Al-Quran','Pada akhir fase E, peserta didik mampu menganalisis ayat-ayat Al-Quran dan Hadis tentang moderasi beragama, toleransi, kelestarian lingkungan hidup, dan etika komunikasi digital dalam kehidupan bermasyarakat.','Prinsip Wasathiyah (keberagamaan moderat), welas asih, dan adab bermedia sosial.',1,'2026-11-28 18:45:04','2026-11-28 18:45:04');
/*!40000 ALTER TABLE `kurikulum_cp_bank` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_dokumen`
--

LOCK TABLES `kurikulum_dokumen` WRITE;
/*!40000 ALTER TABLE `kurikulum_dokumen` DISABLE KEYS */;
INSERT INTO `kurikulum_dokumen` VALUES
(1,7,'dinas','SMA','Kurikulum Satuan Pendidikan (KSP) demo Tahun Pelajaran 2026/2027','','draft',NULL,'','','','Kepala Dinas Pendidikan / Cabang Dinas Pendidikan','','',NULL,'','{\"konteks_wilayah\":\"pedesaan\",\"karakter_sosial_ekonomi\":\"\",\"budaya_lokal_kearifan\":\"\",\"program_unggulan\":\"\",\"pembiasaan_karakter\":\"\",\"mitra_strategis\":\"\",\"swot_kekuatan\":\"\",\"swot_tantangan\":\"\",\"swot_peluang\":\"\",\"fokus_pengembangan\":\"\",\"visi_inti\":\"\",\"misi_poin\":\"\",\"tujuan_jangka_pendek\":\"\",\"tujuan_jangka_menengah\":\"\",\"strategi_deep_learning\":\"\",\"kebijakan_asesmen_kktp\":\"\",\"kriteria_kenaikan_lulus\":\"\",\"alasan_mulok\":\"\",\"pola_supervisi_pkb\":\"\",\"jadwal_evaluasi\":\"\"}','{\"pulled_at\":\"2026-11-26 11:25:09\",\"sekolah\":\"demo\",\"npsn\":\"\",\"nss_nsm\":\"\",\"alamat_lengkap\":\"Kec.\",\"kepala_lembaga\":\"\",\"total_rombel\":0,\"total_siswa\":0,\"siswa_laki\":0,\"siswa_perempuan\":0,\"rombel_detail\":[],\"total_guru\":0,\"guru_mengajar_aktif\":0,\"rasio_guru_siswa\":0,\"total_mapel\":0,\"jurusan\":[],\"ekstrakurikuler\":[],\"hari_efektif\":\"1,2,3,4,5,6\",\"durasi_jp_menit\":45,\"jml_jam_hari\":8,\"jml_jam_jumat\":5,\"jam_masuk\":\"07:15\"}',NULL,1,'2026-11-26 11:25:09','2026-11-29 20:03:16'),
(4,0,'kemenag','MA','Kurikulum Madrasah (KURMA) demo Tahun Pelajaran 2026/2027','','draft',NULL,'','','','Kepala Kantor Kementerian Agama Kab./Kota u.b. Kasi Pendidikan Madrasah','','',NULL,'','{\"konteks_wilayah\":\"pedesaan\",\"karakter_sosial_ekonomi\":\"\",\"budaya_lokal_kearifan\":\"\",\"program_unggulan\":\"\",\"pembiasaan_karakter\":\"\",\"mitra_strategis\":\"\",\"swot_kekuatan\":\"\",\"swot_tantangan\":\"\",\"swot_peluang\":\"\",\"fokus_pengembangan\":\"\",\"visi_inti\":\"\",\"misi_poin\":\"\",\"tujuan_jangka_pendek\":\"\",\"tujuan_jangka_menengah\":\"\",\"strategi_deep_learning\":\"\",\"kebijakan_asesmen_kktp\":\"\",\"kriteria_kenaikan_lulus\":\"\",\"alasan_mulok\":\"\",\"pola_supervisi_pkb\":\"\",\"jadwal_evaluasi\":\"\"}','{\"pulled_at\":\"2026-12-01 02:18:41\",\"sekolah\":\"demo\",\"npsn\":\"\",\"nss_nsm\":\"\",\"alamat_lengkap\":\"Kec.\",\"kepala_lembaga\":\"\",\"total_rombel\":0,\"total_siswa\":0,\"siswa_laki\":0,\"siswa_perempuan\":0,\"rombel_detail\":[],\"total_guru\":0,\"guru_mengajar_aktif\":0,\"rasio_guru_siswa\":0,\"total_mapel\":3,\"jurusan\":[],\"ekstrakurikuler\":[{\"nama_ekstra\":\"Pramuka\",\"kode_ekstra\":\"PRAM\"},{\"nama_ekstra\":\"Baca Tulis Al Quran\",\"kode_ekstra\":\"BTQ\"},{\"nama_ekstra\":\"Tahfidz\",\"kode_ekstra\":\"TFZ\"}],\"hari_efektif\":\"1,2,3,4,5,6\",\"durasi_jp_menit\":45,\"jml_jam_hari\":8,\"jml_jam_jumat\":5,\"jam_masuk\":\"07:15\"}',NULL,NULL,'2026-12-01 02:18:41','2026-12-01 02:18:41');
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
  KEY `idx_kur_eval_dok` (`dokumen_id`,`tanggal_rapat`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
  KEY `idx_kur_kal_dok` (`dokumen_id`,`semester`,`tanggal_mulai`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
  KEY `idx_kur_kok_dok` (`dokumen_id`,`urutan`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_kokurikuler`
--

LOCK TABLES `kurikulum_kokurikuler` WRITE;
/*!40000 ALTER TABLE `kurikulum_kokurikuler` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_kokurikuler` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_mgmp_log`
--

DROP TABLE IF EXISTS `kurikulum_mgmp_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_mgmp_log` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL DEFAULT 1,
  `id_guru` int(11) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `jenis` enum('mgmp_internal','kombel','iht_workshop','rakor_kurikulum') NOT NULL DEFAULT 'kombel',
  `topik` varchar(255) NOT NULL,
  `pemateri` varchar(120) DEFAULT NULL,
  `jumlah_peserta` int(11) NOT NULL DEFAULT 0,
  `notulen` text DEFAULT NULL,
  `rencana_tindak_lanjut` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_smt` (`id_tp`,`id_smt`),
  KEY `idx_mgmp_guru` (`id_guru`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_mgmp_log`
--

LOCK TABLES `kurikulum_mgmp_log` WRITE;
/*!40000 ALTER TABLE `kurikulum_mgmp_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_mgmp_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_perangkat_ajar`
--

DROP TABLE IF EXISTS `kurikulum_perangkat_ajar`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_perangkat_ajar` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL DEFAULT 1,
  `id_guru` int(11) NOT NULL,
  `id_mapel` int(11) NOT NULL,
  `fase` enum('E','F') NOT NULL DEFAULT 'E',
  `tingkat` varchar(10) NOT NULL DEFAULT 'X',
  `jenis` enum('atp','prota','promes','modul_ajar','kktp') NOT NULL DEFAULT 'modul_ajar',
  `judul` varchar(255) NOT NULL,
  `ringkasan` text DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `pendekatan_dl` tinyint(1) NOT NULL DEFAULT 1,
  `insersi_kbc` tinyint(1) NOT NULL DEFAULT 1,
  `status_verifikasi` enum('draft','diajukan','revisi','disahkan') NOT NULL DEFAULT 'diajukan',
  `catatan_wakamad` text DEFAULT NULL,
  `verified_by` int(11) DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_smt_guru` (`id_tp`,`id_smt`,`id_guru`),
  KEY `idx_status` (`status_verifikasi`)
) ENGINE=InnoDB AUTO_INCREMENT=123 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_perangkat_ajar`
--

LOCK TABLES `kurikulum_perangkat_ajar` WRITE;
/*!40000 ALTER TABLE `kurikulum_perangkat_ajar` DISABLE KEYS */;
INSERT INTO `kurikulum_perangkat_ajar` VALUES
(35,7,1,641,175,'E','1','modul_ajar','Modul Ajar: B99B54F1 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/581f83073d7d7122_Modul_Ajar_63_1795994035.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 06:13:55','2026-11-30 06:13:55'),
(36,7,1,643,177,'E','1','modul_ajar','Modul Ajar: B90D233A Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/9cab36b13f0d078f_Modul_Ajar_64_1795994072.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 06:14:32','2026-11-30 06:14:32'),
(39,7,1,671,187,'E','1','modul_ajar','Modul Ajar: B9AF4437 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/59e6565df505a362_Modul_Ajar_66_1795994186.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 06:16:26','2026-11-30 06:16:26'),
(40,7,1,682,190,'E','1','modul_ajar','Modul Ajar: B91C25AB Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/0703571855166960_Modul_Ajar_68_1795995421.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 06:37:01','2026-11-30 06:37:01'),
(41,7,1,684,192,'E','1','modul_ajar','Modul Ajar: B90E2AFE Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/a0e3a0c569df5793_Modul_Ajar_69_1795995439.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 06:37:19','2026-11-30 06:37:19'),
(44,7,1,712,202,'E','1','modul_ajar','Modul Ajar: B95376BF Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/86aa0a718e82909a_Modul_Ajar_71_1795995471.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 06:37:51','2026-11-30 06:37:51'),
(45,7,1,723,205,'E','1','modul_ajar','Modul Ajar: B9C26822 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/d7b7d40a45a1b9fe_Modul_Ajar_73_1795995541.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 06:39:01','2026-11-30 06:39:01'),
(48,7,1,751,215,'E','1','modul_ajar','Modul Ajar: B925C7C3 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/5ae8cf6e906b9379_Modul_Ajar_75_1795995565.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 06:39:25','2026-11-30 06:39:25'),
(51,7,1,815,244,'E','1','modul_ajar','Modul Ajar: B93B2575 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/62d9a1be07594961_Modul_Ajar_78_1795999242.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 07:40:42','2026-11-30 07:40:42'),
(54,7,1,858,259,'E','1','modul_ajar','Modul Ajar: B9764D94 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/b4c2dd1e145e58ac_Modul_Ajar_81_1796012168.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 11:16:08','2026-11-30 11:16:08'),
(56,7,1,898,281,'E','1','modul_ajar','Modul Ajar: B9CBB680 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/81db75f12b8894b0_Modul_Ajar_83_1796016255.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 12:24:15','2026-11-30 12:24:15'),
(58,7,1,941,299,'E','1','modul_ajar','Modul Ajar: B93354A9 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/b38a61d3ada2bea8_Modul_Ajar_84_1796017415.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 12:43:35','2026-11-30 12:43:35'),
(60,7,1,981,317,'E','1','modul_ajar','Modul Ajar: B96C9BD8 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/d7811980942097ce_Modul_Ajar_86_1796017851.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 12:50:51','2026-11-30 12:50:51'),
(62,7,1,1021,332,'E','1','modul_ajar','Modul Ajar: B98CC2AA Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/1d648ef130b06df5_Modul_Ajar_88_1796021551.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 13:52:31','2026-11-30 13:52:31'),
(65,7,1,1071,346,'E','1','modul_ajar','Modul Ajar: B982F464 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/28b336d29a9b58d6_Modul_Ajar_91_1796034167.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 17:22:47','2026-11-30 17:22:47'),
(69,7,1,1113,360,'E','1','modul_ajar','Modul Ajar: B97CBC43 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/02a99b5e6560581a_Modul_Ajar_95_1796034273.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 17:24:33','2026-11-30 17:24:33'),
(72,7,1,1157,374,'E','1','modul_ajar','Modul Ajar: B95B7692 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/a434b653e8d49571_Modul_Ajar_98_1796034403.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 17:26:43','2026-11-30 17:26:43'),
(75,7,1,1201,388,'E','1','modul_ajar','Modul Ajar: B9ED1F23 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/d54d5bb99c23d92d_Modul_Ajar_101_1796035915.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 17:51:55','2026-11-30 17:51:55'),
(78,7,1,1251,402,'E','1','modul_ajar','Modul Ajar: B9789858 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/d279204d21980e01_Modul_Ajar_104_1796047214.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 21:00:14','2026-11-30 21:00:14'),
(81,7,1,1295,416,'E','1','modul_ajar','Modul Ajar: B982B603 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/def2d438dc9d367b_Modul_Ajar_107_1796048306.docx',1,1,'draft',NULL,NULL,NULL,'2026-11-30 21:18:26','2026-11-30 21:18:26'),
(84,7,1,1338,430,'E','1','modul_ajar','Modul Ajar: B9CFB206 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/32acc3b952ccf3ad_Modul_Ajar_110_1796058782.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 00:13:02','2026-12-01 00:13:02'),
(87,7,1,1381,444,'E','1','modul_ajar','Modul Ajar: B94A0925 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/5c7fa17d02f7e02a_Modul_Ajar_113_1796058881.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 00:14:41','2026-12-01 00:14:41'),
(90,7,1,1424,458,'E','1','modul_ajar','Modul Ajar: B9FAAFC2 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/d608e96e11c9e053_Modul_Ajar_116_1796059095.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 00:18:15','2026-12-01 00:18:15'),
(93,7,1,1480,484,'E','1','modul_ajar','Modul Ajar: B91DF550 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/6e89c8cc81bed9a1_Modul_Ajar_119_1796062547.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 01:15:47','2026-12-01 01:15:47'),
(96,7,1,1524,499,'E','1','modul_ajar','Modul Ajar: B980986D Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/14b9e6ae502aefff_Modul_Ajar_122_1796062710.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 01:18:30','2026-12-01 01:18:30'),
(99,7,1,1568,514,'E','1','modul_ajar','Modul Ajar: B9DC38CF Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/3ac7c5285dd9ff17_Modul_Ajar_125_1796064494.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 01:48:14','2026-12-01 01:48:14'),
(106,7,1,1855,650,'E','1','modul_ajar','Modul Ajar: B9D5E472 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/9783a54962e4c23b_Modul_Ajar_136_1796067245.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 02:34:05','2026-12-01 02:34:05'),
(109,7,1,1906,669,'E','1','modul_ajar','Modul Ajar: B9816806 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/7d33c0ed5bcfb54b_Modul_Ajar_139_1796067450.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 02:37:30','2026-12-01 02:37:30'),
(112,7,1,1957,688,'E','1','modul_ajar','Modul Ajar: B9581301 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/20a966e878b18a97_Modul_Ajar_142_1796067619.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 02:40:19','2026-12-01 02:40:19'),
(117,7,1,2083,765,'E','1','modul_ajar','Modul Ajar: B91382F0 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/3cf24e58134a46d0_Modul_Ajar_146_1796131709.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 20:28:29','2026-12-01 20:28:29'),
(118,7,1,2085,767,'E','1','modul_ajar','Modul Ajar: B9018F21 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/555e897179615c45_Modul_Ajar_147_1796131802.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 20:30:02','2026-12-01 20:30:02'),
(119,7,1,2087,769,'E','1','modul_ajar','Modul Ajar: B9691060 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/32c1aafd4ab4e1d0_Modul_Ajar_148_1796131930.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 20:32:10','2026-12-01 20:32:10'),
(122,7,1,2129,787,'E','1','modul_ajar','Modul Ajar: B9172434 Projek AI','Peserta didik dapat menganalisis prinsip dan karakteristik dasar materi secara kritis dan mendalam.','uploads/ai_studio/tenants/demo/docs/6d41d99fb02d0a93_Modul_Ajar_150_1796132087.docx',1,1,'draft',NULL,NULL,NULL,'2026-12-01 20:34:47','2026-12-01 20:34:47');
/*!40000 ALTER TABLE `kurikulum_perangkat_ajar` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_pleno`
--

DROP TABLE IF EXISTS `kurikulum_pleno`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_pleno` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL DEFAULT 1,
  `jenis` enum('tka','asesmen_madrasah','mapel_pilihan','kenaikan_kelas','kelulusan') NOT NULL DEFAULT 'asesmen_madrasah',
  `nomor_ba` varchar(80) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `judul` varchar(255) NOT NULL,
  `pimpinan_rapat` varchar(120) DEFAULT 'Kepala Madrasah',
  `jumlah_hadir` int(11) NOT NULL DEFAULT 0,
  `total_peserta_siswa` int(11) NOT NULL DEFAULT 0,
  `ringkasan_keputusan` text DEFAULT NULL,
  `tindak_lanjut` text DEFAULT NULL,
  `status` enum('draft','disahkan') NOT NULL DEFAULT 'draft',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_jenis` (`id_tp`,`jenis`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_pleno`
--

LOCK TABLES `kurikulum_pleno` WRITE;
/*!40000 ALTER TABLE `kurikulum_pleno` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_pleno` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_proker`
--

DROP TABLE IF EXISTS `kurikulum_proker`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_proker` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL DEFAULT 1,
  `siklus` enum('tahunan','semester','bulanan','mingguan','harian') NOT NULL DEFAULT 'semester',
  `bidang` varchar(80) NOT NULL DEFAULT 'Perencanaan & Kurikulum',
  `nama_program` varchar(255) NOT NULL,
  `tujuan` text DEFAULT NULL,
  `indikator_mutu` varchar(255) DEFAULT NULL,
  `regulasi_acuan` varchar(180) DEFAULT NULL,
  `target_waktu` varchar(100) DEFAULT NULL,
  `pic_nama` varchar(120) DEFAULT 'Wakamad Kurikulum',
  `status` enum('belum','berjalan','selesai','tertunda') NOT NULL DEFAULT 'belum',
  `realisasi_persen` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `catatan` text DEFAULT NULL,
  `urutan` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_siklus` (`id_tp`,`siklus`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_proker`
--

LOCK TABLES `kurikulum_proker` WRITE;
/*!40000 ALTER TABLE `kurikulum_proker` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_proker` ENABLE KEYS */;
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
  KEY `idx_kur_jp_dok` (`dokumen_id`,`kelompok`,`urutan`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_struktur_jp`
--

LOCK TABLES `kurikulum_struktur_jp` WRITE;
/*!40000 ALTER TABLE `kurikulum_struktur_jp` DISABLE KEYS */;
INSERT INTO `kurikulum_struktur_jp` VALUES
(30,2,534,'Bahasa Indonesia','wajib','Semua',2,0,36,72,'2','',1,'2026-12-01 02:18:13','2026-12-01 02:18:13'),
(31,2,533,'Fisika','pilihan','Semua',2,0,36,72,'2','',2,'2026-12-01 02:18:13','2026-12-01 02:18:13'),
(32,2,532,'Matematika','wajib','Semua',2,0,36,72,'2','',3,'2026-12-01 02:18:13','2026-12-01 02:18:13'),
(33,3,544,'Bahasa Indonesia','wajib','Semua',4,0,36,144,'2+2','',1,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(34,3,543,'Fisika','pilihan','Semua',2,0,36,72,'2','',2,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(35,3,542,'Matematika','wajib','Semua',4,0,36,144,'2+2','',3,'2026-12-01 02:18:27','2026-12-01 02:18:27'),
(37,4,544,'Bahasa Indonesia','wajib','Semua',4,0,36,144,'2+2','',1,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(38,4,543,'Fisika','pilihan','Semua',2,0,36,72,'2','',2,'2026-12-01 02:18:41','2026-12-01 02:18:41'),
(39,4,542,'Matematika','wajib','Semua',4,0,36,144,'2+2','',3,'2026-12-01 02:18:41','2026-12-01 02:18:41');
/*!40000 ALTER TABLE `kurikulum_struktur_jp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `kurikulum_supervisi`
--

DROP TABLE IF EXISTS `kurikulum_supervisi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `kurikulum_supervisi` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL DEFAULT 1,
  `id_guru` int(11) NOT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `kelas_observasi` varchar(40) DEFAULT NULL,
  `supervisor_nama` varchar(120) NOT NULL DEFAULT 'Kepala Madrasah / Wakamad Kurikulum',
  `tanggal` date NOT NULL,
  `tahap` enum('pra_observasi','observasi_kelas','pasca_observasi') NOT NULL DEFAULT 'observasi_kelas',
  `skor_perencanaan` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `skor_deep_learning` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `skor_kbc` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `skor_asesmen` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `nilai_akhir` decimal(5,2) NOT NULL DEFAULT 0.00,
  `predikat` varchar(30) DEFAULT 'Belum Dinilai',
  `catatan_pembinaan` text DEFAULT NULL,
  `tindak_lanjut` text DEFAULT NULL,
  `status` enum('terjadwal','selesai') NOT NULL DEFAULT 'terjadwal',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_smt_guru` (`id_tp`,`id_smt`,`id_guru`)
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `kurikulum_supervisi`
--

LOCK TABLES `kurikulum_supervisi` WRITE;
/*!40000 ALTER TABLE `kurikulum_supervisi` DISABLE KEYS */;
/*!40000 ALTER TABLE `kurikulum_supervisi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `level_guru`
--

DROP TABLE IF EXISTS `level_guru`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `level_guru` (
  `id_level` int(11) NOT NULL AUTO_INCREMENT,
  `level` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id_level`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `level_guru`
--

LOCK TABLES `level_guru` WRITE;
/*!40000 ALTER TABLE `level_guru` DISABLE KEYS */;
INSERT INTO `level_guru` VALUES
(1,'Kepala Sekolah'),
(2,'Wakil Kepala Sekolah'),
(3,'Bimbingan Konseling'),
(4,'Walikelas'),
(5,'Guru'),
(6,'KA TU');
/*!40000 ALTER TABLE `level_guru` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `level_kelas`
--

DROP TABLE IF EXISTS `level_kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `level_kelas` (
  `id_level` int(11) NOT NULL,
  `level` varchar(2) DEFAULT NULL,
  PRIMARY KEY (`id_level`) USING BTREE,
  KEY `index_id_level` (`id_level`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `level_kelas`
--

LOCK TABLES `level_kelas` WRITE;
/*!40000 ALTER TABLE `level_kelas` DISABLE KEYS */;
INSERT INTO `level_kelas` VALUES
(1,'3');
/*!40000 ALTER TABLE `level_kelas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log`
--

DROP TABLE IF EXISTS `log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `log` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `log_time` datetime NOT NULL DEFAULT current_timestamp(),
  `id_user` int(11) NOT NULL,
  `id_group` int(11) NOT NULL,
  `name_group` mediumtext NOT NULL,
  `log_type` int(11) NOT NULL,
  `log_desc` mediumtext NOT NULL,
  `address` mediumtext NOT NULL,
  `agent` mediumtext NOT NULL,
  `device` mediumtext NOT NULL,
  PRIMARY KEY (`id_log`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=4693 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log`
--

LOCK TABLES `log` WRITE;
/*!40000 ALTER TABLE `log` DISABLE KEYS */;
INSERT INTO `log` VALUES
(1,'2026-11-26 01:01:20',1,1,'admin',0,'Login','103.242.105.9','Chrome 158.0.0.0','Linux'),
(2,'2026-11-26 01:01:46',1,1,'admin',0,'menghapus tahun pelajaran','103.242.105.9','Chrome 158.0.0.0','Linux'),
(3,'2026-11-26 01:01:51',1,1,'admin',0,'menghapus tahun pelajaran','103.242.105.9','Chrome 158.0.0.0','Linux'),
(4,'2026-11-26 02:29:02',1,1,'admin',0,'Login','103.242.105.9','Chrome 158.0.0.0','Linux'),
(5,'2026-11-26 11:20:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan','Unknown Platform'),
(6,'2026-11-26 11:21:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan','Unknown Platform'),
(7,'2026-11-26 11:24:57',1,1,'admin',0,'Login','43.165.196.234','Chrome 159.0.8154.6','Linux'),
(8,'2026-11-26 20:06:16',1,1,'admin',0,'Login','114.122.105.149','Chrome 158.0.0.0','Linux'),
(9,'2026-11-26 20:37:36',1,1,'admin',0,'Login','114.122.105.149','Firefox 161.0','Linux'),
(10,'2026-11-26 21:24:28',1,1,'admin',0,'Login','114.122.105.149','Firefox 161.0','Linux'),
(11,'2026-11-26 21:36:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(12,'2026-11-26 21:42:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(13,'2026-11-26 21:43:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(14,'2026-11-26 21:50:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(15,'2026-11-26 21:55:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(16,'2026-11-26 21:55:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(17,'2026-11-26 21:56:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(18,'2026-11-26 22:35:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(19,'2026-11-26 22:48:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(20,'2026-11-26 22:51:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(21,'2026-11-27 03:38:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(22,'2026-11-27 04:27:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(23,'2026-11-27 04:34:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(24,'2026-11-27 04:54:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(25,'2026-11-27 05:26:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(26,'2026-11-27 05:49:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(27,'2026-11-27 06:03:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(28,'2026-11-27 06:05:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(29,'2026-11-27 06:14:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(30,'2026-11-27 06:16:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(31,'2026-11-27 06:18:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(32,'2026-11-27 13:48:42',1,1,'admin',0,'Login','182.10.98.135','Chrome 158.0.0.0','Android'),
(33,'2026-11-28 18:36:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(34,'2026-11-28 18:37:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(35,'2026-11-28 18:37:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(36,'2026-11-28 18:37:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(37,'2026-11-28 18:38:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(38,'2026-11-28 18:38:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(39,'2026-11-28 18:44:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(40,'2026-11-28 18:52:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(41,'2026-11-28 18:52:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(42,'2026-11-28 18:54:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(43,'2026-11-28 19:01:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(44,'2026-11-28 19:01:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(45,'2026-11-28 19:02:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(46,'2026-11-28 19:02:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(47,'2026-11-28 20:13:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(48,'2026-11-28 20:16:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(49,'2026-11-28 20:16:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(50,'2026-11-28 20:16:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(51,'2026-11-28 20:37:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(52,'2026-11-28 20:37:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(53,'2026-11-28 20:37:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(54,'2026-11-28 20:48:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(55,'2026-11-28 20:49:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(56,'2026-11-28 20:51:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(57,'2026-11-28 20:51:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(58,'2026-11-28 20:51:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(59,'2026-11-28 20:59:18',1,1,'admin',0,'Login','127.0.0.1','Chrome 159.0.0.0','Linux'),
(60,'2026-11-28 21:01:19',1,1,'admin',0,'Login','127.0.0.1','Chrome 159.0.0.0','Linux'),
(61,'2026-11-28 21:01:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(62,'2026-11-28 21:01:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(63,'2026-11-28 21:02:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(64,'2026-11-28 21:09:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(65,'2026-11-28 21:09:57',1,1,'admin',0,'Login','127.0.0.1','Chrome 159.0.0.0','Linux'),
(66,'2026-11-28 21:11:51',1,1,'admin',0,'Login','127.0.0.1','Chrome 159.0.0.0','Linux'),
(67,'2026-11-28 21:12:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(68,'2026-11-28 21:12:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(69,'2026-11-28 21:12:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(70,'2026-11-28 21:12:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(71,'2026-11-28 21:19:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(72,'2026-11-28 21:19:32',1,1,'admin',0,'Login','127.0.0.1','Chrome 159.0.0.0','Linux'),
(73,'2026-11-28 21:20:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(74,'2026-11-28 21:20:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(75,'2026-11-28 21:20:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(76,'2026-11-28 21:20:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(77,'2026-11-28 21:30:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(78,'2026-11-28 21:30:48',1,1,'admin',0,'Login','127.0.0.1','Chrome 159.0.0.0','Linux'),
(79,'2026-11-28 21:32:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(80,'2026-11-28 21:32:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(81,'2026-11-28 21:32:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(82,'2026-11-28 21:32:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(83,'2026-11-28 21:32:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(84,'2026-11-28 21:40:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(85,'2026-11-28 21:40:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(86,'2026-11-28 21:40:05',1,1,'admin',0,'Login','127.0.0.1','Chrome 159.0.0.0','Linux'),
(87,'2026-11-28 21:41:20',1,1,'admin',0,'Login','127.0.0.1','Chrome 159.0.0.0','Linux'),
(88,'2026-11-28 21:41:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(89,'2026-11-28 21:41:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(90,'2026-11-28 21:41:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(91,'2026-11-28 21:41:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(92,'2026-11-28 21:41:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(93,'2026-11-28 21:41:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(94,'2026-11-28 21:46:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(95,'2026-11-28 21:46:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(96,'2026-11-28 21:46:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(97,'2026-11-28 21:46:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(98,'2026-11-28 21:46:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(99,'2026-11-28 21:46:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(100,'2026-11-28 22:08:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(101,'2026-11-28 22:09:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(102,'2026-11-28 22:09:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(103,'2026-11-28 22:09:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(104,'2026-11-28 22:09:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(105,'2026-11-28 22:09:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(106,'2026-11-28 22:09:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(107,'2026-11-28 22:09:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(108,'2026-11-28 22:17:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(110,'2026-11-28 22:17:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(111,'2026-11-28 22:17:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(112,'2026-11-28 22:17:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(113,'2026-11-28 22:17:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(114,'2026-11-28 22:17:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(115,'2026-11-28 22:17:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(116,'2026-11-28 22:25:28',1,1,'admin',0,'Login','114.122.110.236','Chrome 148.0.7778.280','Linux'),
(117,'2026-11-28 22:30:29',1,1,'admin',0,'Login','114.122.110.236','Chrome 148.0.7778.280','Linux'),
(118,'2026-11-28 22:37:24',1,1,'admin',0,'Login','43.165.196.234','Chrome 159.0.0.0','Linux'),
(119,'2026-11-28 22:38:58',1,1,'admin',0,'Login','43.165.196.234','Chrome 159.0.0.0','Linux'),
(120,'2026-11-28 22:40:20',1,1,'admin',0,'Login','43.165.196.234','Chrome 159.0.0.0','Linux'),
(121,'2026-11-28 22:42:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(128,'2026-11-28 22:42:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(130,'2026-11-28 22:45:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(132,'2026-11-28 22:45:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(139,'2026-11-28 22:46:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(146,'2026-11-29 00:24:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(156,'2026-11-29 00:25:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(157,'2026-11-29 00:25:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(158,'2026-11-29 00:25:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(159,'2026-11-29 00:26:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(160,'2026-11-29 00:26:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(170,'2026-11-29 00:26:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(180,'2026-11-29 00:26:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(182,'2026-11-29 02:03:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(195,'2026-11-29 02:03:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(197,'2026-11-29 02:04:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(199,'2026-11-29 02:04:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(201,'2026-11-29 02:04:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(203,'2026-11-29 02:04:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(205,'2026-11-29 02:04:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(206,'2026-11-29 02:04:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(207,'2026-11-29 02:08:05',1,1,'admin',0,'Login','43.165.196.234','Chrome 159.0.0.0','Linux'),
(208,'2026-11-29 02:09:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(221,'2026-11-29 02:09:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(223,'2026-11-29 10:35:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(225,'2026-11-29 10:35:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(238,'2026-11-29 10:35:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(239,'2026-11-29 10:35:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(240,'2026-11-29 10:35:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(241,'2026-11-29 10:35:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(242,'2026-11-29 10:35:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(243,'2026-11-29 10:35:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(244,'2026-11-29 10:38:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(245,'2026-11-29 10:38:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(246,'2026-11-29 10:38:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(247,'2026-11-29 10:38:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(248,'2026-11-29 10:38:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(249,'2026-11-29 10:38:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(251,'2026-11-29 10:38:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(252,'2026-11-29 10:57:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(253,'2026-11-29 10:57:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(254,'2026-11-29 10:58:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(255,'2026-11-29 10:58:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(256,'2026-11-29 10:58:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(257,'2026-11-29 10:59:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(258,'2026-11-29 10:59:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(259,'2026-11-29 10:59:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(260,'2026-11-29 10:59:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(261,'2026-11-29 10:59:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(262,'2026-11-29 10:59:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(263,'2026-11-29 10:59:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(265,'2026-11-29 10:59:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(266,'2026-11-29 11:09:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(267,'2026-11-29 11:09:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(268,'2026-11-29 11:16:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(269,'2026-11-29 11:16:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(270,'2026-11-29 11:23:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(271,'2026-11-29 11:23:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(272,'2026-11-29 11:23:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(273,'2026-11-29 11:23:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(274,'2026-11-29 11:30:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(275,'2026-11-29 11:30:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(276,'2026-11-29 11:38:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(277,'2026-11-29 11:38:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(278,'2026-11-29 11:38:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(279,'2026-11-29 11:38:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(280,'2026-11-29 11:38:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(281,'2026-11-29 11:48:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(282,'2026-11-29 11:48:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(283,'2026-11-29 11:48:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(284,'2026-11-29 11:48:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(285,'2026-11-29 14:32:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(286,'2026-11-29 14:32:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(287,'2026-11-29 14:32:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(288,'2026-11-29 14:32:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(289,'2026-11-29 14:32:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(290,'2026-11-29 14:32:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(291,'2026-11-29 14:34:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(292,'2026-11-29 14:34:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(293,'2026-11-29 14:34:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(294,'2026-11-29 14:34:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(295,'2026-11-29 14:34:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(296,'2026-11-29 14:34:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(297,'2026-11-29 15:04:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(298,'2026-11-29 15:04:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(299,'2026-11-29 15:04:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(300,'2026-11-29 15:04:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(301,'2026-11-29 15:04:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(302,'2026-11-29 15:04:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(303,'2026-11-29 15:53:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(305,'2026-11-29 15:53:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(306,'2026-11-29 15:53:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(307,'2026-11-29 15:53:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(308,'2026-11-29 15:53:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(309,'2026-11-29 15:55:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(310,'2026-11-29 15:56:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(314,'2026-11-29 15:56:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(318,'2026-11-29 15:56:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(320,'2026-11-29 15:57:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(324,'2026-11-29 15:59:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(329,'2026-11-29 15:59:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(330,'2026-11-29 15:59:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(335,'2026-11-29 15:59:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(348,'2026-11-29 16:00:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(350,'2026-11-29 16:00:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(351,'2026-11-29 16:00:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(352,'2026-11-29 16:00:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(353,'2026-11-29 16:00:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(354,'2026-11-29 16:00:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(355,'2026-11-29 16:00:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(356,'2026-11-29 16:00:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(357,'2026-11-29 16:00:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(358,'2026-11-29 16:00:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(359,'2026-11-29 16:00:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(360,'2026-11-29 16:03:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(365,'2026-11-29 16:08:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(370,'2026-11-29 16:09:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(371,'2026-11-29 16:09:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(376,'2026-11-29 16:09:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(389,'2026-11-29 16:09:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(391,'2026-11-29 16:09:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(392,'2026-11-29 16:09:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(393,'2026-11-29 16:09:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(394,'2026-11-29 16:09:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(395,'2026-11-29 16:09:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(396,'2026-11-29 16:09:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(397,'2026-11-29 16:09:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(398,'2026-11-29 16:09:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(399,'2026-11-29 16:09:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(400,'2026-11-29 16:09:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(401,'2026-11-29 16:11:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(402,'2026-11-29 16:11:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(407,'2026-11-29 16:11:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(420,'2026-11-29 16:11:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(422,'2026-11-29 16:11:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(423,'2026-11-29 16:11:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(424,'2026-11-29 16:11:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(425,'2026-11-29 16:11:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(426,'2026-11-29 16:11:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(427,'2026-11-29 16:11:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(428,'2026-11-29 16:11:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(429,'2026-11-29 16:11:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(430,'2026-11-29 16:11:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(431,'2026-11-29 16:11:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(432,'2026-11-29 17:04:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(433,'2026-11-29 17:06:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(435,'2026-11-29 17:06:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(437,'2026-11-29 17:07:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(439,'2026-11-29 17:12:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(441,'2026-11-29 17:14:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(443,'2026-11-29 17:14:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(445,'2026-11-29 17:14:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(446,'2026-11-29 17:14:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(451,'2026-11-29 17:14:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(453,'2026-11-29 17:14:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(466,'2026-11-29 17:14:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(468,'2026-11-29 17:14:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(469,'2026-11-29 17:14:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(470,'2026-11-29 17:14:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(471,'2026-11-29 17:15:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(472,'2026-11-29 17:15:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(473,'2026-11-29 17:15:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(474,'2026-11-29 17:15:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(475,'2026-11-29 17:15:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(476,'2026-11-29 17:15:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(477,'2026-11-29 17:15:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(478,'2026-11-29 17:26:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(479,'2026-11-29 17:29:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(481,'2026-11-29 17:29:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(483,'2026-11-29 17:30:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(485,'2026-11-29 17:31:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(487,'2026-11-29 17:31:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(489,'2026-11-29 17:31:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(491,'2026-11-29 17:38:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(493,'2026-11-29 17:38:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(494,'2026-11-29 17:39:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(495,'2026-11-29 17:39:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(500,'2026-11-29 17:39:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(502,'2026-11-29 17:39:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(504,'2026-11-29 17:39:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(517,'2026-11-29 17:39:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(519,'2026-11-29 17:39:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(520,'2026-11-29 17:39:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(521,'2026-11-29 17:39:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(522,'2026-11-29 17:39:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(523,'2026-11-29 17:39:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(524,'2026-11-29 17:39:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(525,'2026-11-29 17:39:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(526,'2026-11-29 17:39:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(527,'2026-11-29 17:39:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(528,'2026-11-29 17:39:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(529,'2026-11-29 17:42:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(531,'2026-11-29 17:42:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(533,'2026-11-29 17:45:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(535,'2026-11-29 17:46:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(536,'2026-11-29 17:46:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(537,'2026-11-29 17:46:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(542,'2026-11-29 17:46:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(544,'2026-11-29 17:47:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(546,'2026-11-29 17:47:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(559,'2026-11-29 17:47:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(561,'2026-11-29 17:47:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(562,'2026-11-29 17:47:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(563,'2026-11-29 17:47:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(564,'2026-11-29 17:47:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(565,'2026-11-29 17:47:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(566,'2026-11-29 17:47:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(567,'2026-11-29 17:47:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(568,'2026-11-29 17:47:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(569,'2026-11-29 17:47:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(570,'2026-11-29 17:47:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(571,'2026-11-29 17:50:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(573,'2026-11-29 17:51:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(574,'2026-11-29 17:51:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(579,'2026-11-29 17:51:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(581,'2026-11-29 17:52:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(583,'2026-11-29 17:52:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(596,'2026-11-29 17:52:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(598,'2026-11-29 17:52:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(599,'2026-11-29 17:52:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(600,'2026-11-29 17:52:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(601,'2026-11-29 17:52:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(602,'2026-11-29 17:52:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(603,'2026-11-29 17:52:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(604,'2026-11-29 17:52:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(605,'2026-11-29 17:52:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(606,'2026-11-29 17:52:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(607,'2026-11-29 17:52:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(608,'2026-11-29 18:24:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(609,'2026-11-29 18:26:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(610,'2026-11-29 18:26:34',332,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(611,'2026-11-29 18:26:34',333,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(612,'2026-11-29 18:26:34',334,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(613,'2026-11-29 18:26:34',335,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(614,'2026-11-29 18:37:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(615,'2026-11-29 18:37:14',336,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(616,'2026-11-29 18:37:14',337,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(617,'2026-11-29 18:37:15',338,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(618,'2026-11-29 18:37:15',339,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(619,'2026-11-29 18:37:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(620,'2026-11-29 18:37:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(621,'2026-11-29 18:37:36',340,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(622,'2026-11-29 18:37:36',341,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(623,'2026-11-29 18:37:36',342,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(624,'2026-11-29 18:37:36',343,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(625,'2026-11-29 18:38:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(626,'2026-11-29 18:38:16',344,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(627,'2026-11-29 18:38:16',345,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(628,'2026-11-29 18:38:17',346,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(629,'2026-11-29 18:38:17',347,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(630,'2026-11-29 18:40:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(631,'2026-11-29 18:40:23',348,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(632,'2026-11-29 18:40:23',349,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(633,'2026-11-29 18:40:23',350,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(634,'2026-11-29 18:40:23',351,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(635,'2026-11-29 18:41:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(636,'2026-11-29 18:41:38',352,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(637,'2026-11-29 18:41:38',353,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(638,'2026-11-29 18:41:39',354,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(639,'2026-11-29 18:41:39',355,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(640,'2026-11-29 18:41:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(641,'2026-11-29 18:41:59',356,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(642,'2026-11-29 18:41:59',357,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(643,'2026-11-29 18:41:59',358,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(644,'2026-11-29 18:41:59',359,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(645,'2026-11-29 18:42:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(646,'2026-11-29 18:42:11',360,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(647,'2026-11-29 18:42:11',361,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(648,'2026-11-29 18:42:12',362,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(649,'2026-11-29 18:42:12',363,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(650,'2026-11-29 18:42:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(651,'2026-11-29 18:42:59',364,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(652,'2026-11-29 18:42:59',365,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(653,'2026-11-29 18:42:59',366,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(654,'2026-11-29 18:42:59',367,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(655,'2026-11-29 18:43:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(656,'2026-11-29 18:43:12',368,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(657,'2026-11-29 18:43:12',369,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(658,'2026-11-29 18:43:12',370,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(659,'2026-11-29 18:43:12',371,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(660,'2026-11-29 18:44:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(661,'2026-11-29 18:44:39',372,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(662,'2026-11-29 18:44:39',373,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(663,'2026-11-29 18:44:39',374,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(664,'2026-11-29 18:44:40',375,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(665,'2026-11-29 18:45:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(666,'2026-11-29 18:45:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(671,'2026-11-29 18:45:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(673,'2026-11-29 18:45:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(675,'2026-11-29 18:45:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(676,'2026-11-29 18:45:25',388,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(677,'2026-11-29 18:45:26',389,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(678,'2026-11-29 18:45:26',390,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(679,'2026-11-29 18:45:26',391,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(680,'2026-11-29 18:45:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(693,'2026-11-29 18:45:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(695,'2026-11-29 18:45:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(696,'2026-11-29 18:45:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(697,'2026-11-29 18:45:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(698,'2026-11-29 18:45:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(699,'2026-11-29 18:45:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(700,'2026-11-29 18:45:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(701,'2026-11-29 18:45:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(702,'2026-11-29 18:45:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(703,'2026-11-29 18:45:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(704,'2026-11-29 18:45:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(705,'2026-11-29 19:17:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(711,'2026-11-29 19:19:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(717,'2026-11-29 19:20:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(723,'2026-11-29 19:21:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(729,'2026-11-29 19:22:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(730,'2026-11-29 19:22:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(735,'2026-11-29 19:22:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(737,'2026-11-29 19:22:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(739,'2026-11-29 19:22:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(740,'2026-11-29 19:22:57',438,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(741,'2026-11-29 19:22:57',439,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(742,'2026-11-29 19:22:57',440,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(743,'2026-11-29 19:22:57',441,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(744,'2026-11-29 19:22:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(750,'2026-11-29 19:23:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(763,'2026-11-29 19:23:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(765,'2026-11-29 19:23:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(766,'2026-11-29 19:23:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(767,'2026-11-29 19:23:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(768,'2026-11-29 19:23:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(769,'2026-11-29 19:23:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(770,'2026-11-29 19:23:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(771,'2026-11-29 19:23:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(772,'2026-11-29 19:23:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(773,'2026-11-29 19:23:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(774,'2026-11-29 19:23:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(775,'2026-11-29 19:24:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(781,'2026-11-29 19:24:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(782,'2026-11-29 19:24:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(787,'2026-11-29 19:24:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(789,'2026-11-29 19:24:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(791,'2026-11-29 19:24:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(792,'2026-11-29 19:24:41',478,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(793,'2026-11-29 19:24:41',479,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(794,'2026-11-29 19:24:42',480,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(795,'2026-11-29 19:24:42',481,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(796,'2026-11-29 19:24:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(802,'2026-11-29 19:24:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(815,'2026-11-29 19:24:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(817,'2026-11-29 19:24:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(818,'2026-11-29 19:24:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(819,'2026-11-29 19:24:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(820,'2026-11-29 19:24:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(821,'2026-11-29 19:24:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(822,'2026-11-29 19:24:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(823,'2026-11-29 19:24:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(824,'2026-11-29 19:24:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(825,'2026-11-29 19:24:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(826,'2026-11-29 19:24:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(827,'2026-11-29 19:26:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(830,'2026-11-29 19:27:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(836,'2026-11-29 19:28:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(837,'2026-11-29 19:28:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(842,'2026-11-29 19:28:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(844,'2026-11-29 19:28:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(846,'2026-11-29 19:28:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(847,'2026-11-29 19:28:51',523,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(848,'2026-11-29 19:28:51',524,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(849,'2026-11-29 19:28:52',525,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(850,'2026-11-29 19:28:52',526,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(851,'2026-11-29 19:28:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(857,'2026-11-29 19:28:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(870,'2026-11-29 19:28:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(872,'2026-11-29 19:28:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(873,'2026-11-29 19:28:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(874,'2026-11-29 19:28:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(875,'2026-11-29 19:28:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(876,'2026-11-29 19:28:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(877,'2026-11-29 19:29:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(878,'2026-11-29 19:29:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(879,'2026-11-29 19:29:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(880,'2026-11-29 19:29:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(881,'2026-11-29 19:29:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(882,'2026-11-29 19:44:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(883,'2026-11-29 20:02:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(890,'2026-11-29 20:03:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(897,'2026-11-29 20:07:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(904,'2026-11-29 20:08:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(905,'2026-11-29 20:08:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(906,'2026-11-29 20:08:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(911,'2026-11-29 20:08:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(913,'2026-11-29 20:08:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(915,'2026-11-29 20:08:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(916,'2026-11-29 20:08:34',576,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(917,'2026-11-29 20:08:34',577,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(918,'2026-11-29 20:08:35',578,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(919,'2026-11-29 20:08:35',579,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(920,'2026-11-29 20:08:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(926,'2026-11-29 20:08:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(933,'2026-11-29 20:08:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(946,'2026-11-29 20:08:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(948,'2026-11-29 20:08:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(949,'2026-11-29 20:08:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(950,'2026-11-29 20:08:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(951,'2026-11-29 20:08:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(952,'2026-11-29 20:08:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(953,'2026-11-29 20:08:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(954,'2026-11-29 20:08:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(955,'2026-11-29 20:08:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(956,'2026-11-29 20:08:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(957,'2026-11-29 20:08:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(958,'2026-11-29 20:42:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(959,'2026-11-29 20:48:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(966,'2026-11-29 20:50:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(973,'2026-11-29 20:51:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(980,'2026-11-29 21:34:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(987,'2026-11-29 22:07:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(994,'2026-11-29 22:08:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1001,'2026-11-29 22:08:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1008,'2026-11-29 22:10:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1015,'2026-11-29 22:13:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1016,'2026-11-29 22:13:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1023,'2026-11-29 22:13:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1024,'2026-11-29 22:13:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1029,'2026-11-29 22:13:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1031,'2026-11-29 22:13:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1033,'2026-11-29 22:13:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1034,'2026-11-29 22:13:43',671,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1035,'2026-11-29 22:13:43',672,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1036,'2026-11-29 22:13:43',673,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1037,'2026-11-29 22:13:43',674,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1038,'2026-11-29 22:13:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1044,'2026-11-29 22:13:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1051,'2026-11-29 22:13:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1058,'2026-11-29 22:13:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1071,'2026-11-29 22:13:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1073,'2026-11-29 22:13:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1074,'2026-11-29 22:13:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1075,'2026-11-29 22:13:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1076,'2026-11-29 22:13:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1077,'2026-11-29 22:13:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1078,'2026-11-29 22:13:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1079,'2026-11-29 22:13:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1080,'2026-11-29 22:13:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1081,'2026-11-29 22:13:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1082,'2026-11-29 22:13:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1083,'2026-11-29 22:43:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1084,'2026-11-29 23:00:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1090,'2026-11-29 23:01:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1096,'2026-11-29 23:02:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1102,'2026-11-29 23:02:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1108,'2026-11-29 23:03:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1109,'2026-11-29 23:03:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1114,'2026-11-29 23:03:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1116,'2026-11-29 23:03:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1118,'2026-11-29 23:03:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1119,'2026-11-29 23:03:49',738,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1120,'2026-11-29 23:03:49',739,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1121,'2026-11-29 23:03:49',740,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1122,'2026-11-29 23:03:49',741,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1123,'2026-11-29 23:03:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1129,'2026-11-29 23:03:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1136,'2026-11-29 23:03:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1143,'2026-11-29 23:03:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1149,'2026-11-30 00:48:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1155,'2026-11-30 00:51:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1161,'2026-11-30 00:52:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1167,'2026-11-30 00:53:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1173,'2026-11-30 00:53:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1179,'2026-11-30 00:54:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1185,'2026-11-30 00:54:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1191,'2026-11-30 00:54:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1197,'2026-11-30 00:54:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1203,'2026-11-30 00:54:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1209,'2026-11-30 00:54:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1215,'2026-11-30 00:54:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1221,'2026-11-30 00:54:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1227,'2026-11-30 00:54:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1233,'2026-11-30 00:54:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1239,'2026-11-30 00:55:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1245,'2026-11-30 00:55:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1251,'2026-11-30 00:55:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1257,'2026-11-30 00:56:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1258,'2026-11-30 00:56:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1264,'2026-11-30 01:02:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1270,'2026-11-30 05:16:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1271,'2026-11-30 05:16:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1272,'2026-11-30 05:17:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1278,'2026-11-30 05:18:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1284,'2026-11-30 05:18:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1290,'2026-11-30 05:19:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1296,'2026-11-30 05:24:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1302,'2026-11-30 05:24:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1303,'2026-11-30 05:24:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1308,'2026-11-30 05:24:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1310,'2026-11-30 05:24:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1312,'2026-11-30 05:24:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1313,'2026-11-30 05:24:38',901,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1314,'2026-11-30 05:24:38',902,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1315,'2026-11-30 05:24:39',903,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1316,'2026-11-30 05:24:39',904,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1317,'2026-11-30 05:24:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1323,'2026-11-30 05:24:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1330,'2026-11-30 05:24:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1337,'2026-11-30 05:24:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1343,'2026-11-30 05:24:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1349,'2026-11-30 05:24:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1362,'2026-11-30 05:24:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1364,'2026-11-30 05:24:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1365,'2026-11-30 05:24:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1366,'2026-11-30 05:24:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1367,'2026-11-30 05:24:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1368,'2026-11-30 05:24:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1369,'2026-11-30 05:24:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1370,'2026-11-30 05:24:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1371,'2026-11-30 05:24:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1372,'2026-11-30 05:24:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1373,'2026-11-30 05:24:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1374,'2026-11-30 05:40:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1380,'2026-11-30 05:41:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1386,'2026-11-30 05:41:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1392,'2026-11-30 05:43:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1393,'2026-11-30 05:43:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1399,'2026-11-30 05:43:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1405,'2026-11-30 05:43:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1411,'2026-11-30 05:44:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1412,'2026-11-30 05:44:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1417,'2026-11-30 05:44:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1419,'2026-11-30 05:44:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1421,'2026-11-30 05:44:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1422,'2026-11-30 05:44:07',988,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1423,'2026-11-30 05:44:07',989,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1424,'2026-11-30 05:44:07',990,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1425,'2026-11-30 05:44:07',991,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1426,'2026-11-30 05:44:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1432,'2026-11-30 05:44:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1439,'2026-11-30 05:44:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1446,'2026-11-30 05:44:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1452,'2026-11-30 05:44:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1458,'2026-11-30 05:44:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1471,'2026-11-30 05:44:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1473,'2026-11-30 05:44:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1474,'2026-11-30 05:44:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1475,'2026-11-30 05:44:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1476,'2026-11-30 05:44:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1477,'2026-11-30 05:44:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1478,'2026-11-30 05:44:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1479,'2026-11-30 05:44:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1480,'2026-11-30 05:44:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1481,'2026-11-30 05:44:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1482,'2026-11-30 05:44:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1483,'2026-11-30 05:47:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1489,'2026-11-30 05:47:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1490,'2026-11-30 06:06:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1491,'2026-11-30 06:07:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1492,'2026-11-30 06:07:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1493,'2026-11-30 06:07:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1494,'2026-11-30 06:08:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1495,'2026-11-30 06:13:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1500,'2026-11-30 06:14:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1505,'2026-11-30 06:16:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1506,'2026-11-30 06:16:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1511,'2026-11-30 06:16:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1513,'2026-11-30 06:16:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1515,'2026-11-30 06:16:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1516,'2026-11-30 06:16:15',1058,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1517,'2026-11-30 06:16:16',1059,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1518,'2026-11-30 06:16:16',1060,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1519,'2026-11-30 06:16:16',1061,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1520,'2026-11-30 06:16:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1526,'2026-11-30 06:16:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1533,'2026-11-30 06:16:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1540,'2026-11-30 06:16:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1546,'2026-11-30 06:16:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1552,'2026-11-30 06:16:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1557,'2026-11-30 06:16:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1570,'2026-11-30 06:16:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1572,'2026-11-30 06:16:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1573,'2026-11-30 06:16:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1574,'2026-11-30 06:16:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1575,'2026-11-30 06:16:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1576,'2026-11-30 06:16:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1577,'2026-11-30 06:16:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1578,'2026-11-30 06:16:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1579,'2026-11-30 06:16:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1580,'2026-11-30 06:16:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1581,'2026-11-30 06:16:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1582,'2026-11-30 06:37:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1588,'2026-11-30 06:37:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1594,'2026-11-30 06:37:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1595,'2026-11-30 06:37:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1600,'2026-11-30 06:37:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1602,'2026-11-30 06:37:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1604,'2026-11-30 06:37:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1605,'2026-11-30 06:37:40',1129,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1606,'2026-11-30 06:37:40',1130,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1607,'2026-11-30 06:37:40',1131,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1608,'2026-11-30 06:37:40',1132,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1609,'2026-11-30 06:37:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1615,'2026-11-30 06:37:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1622,'2026-11-30 06:37:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1629,'2026-11-30 06:37:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1635,'2026-11-30 06:37:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1641,'2026-11-30 06:37:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1647,'2026-11-30 06:37:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1660,'2026-11-30 06:37:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1662,'2026-11-30 06:37:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1663,'2026-11-30 06:37:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1664,'2026-11-30 06:37:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1665,'2026-11-30 06:37:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1666,'2026-11-30 06:37:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1667,'2026-11-30 06:37:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1668,'2026-11-30 06:37:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1669,'2026-11-30 06:37:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1670,'2026-11-30 06:37:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1671,'2026-11-30 06:37:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1672,'2026-11-30 06:39:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1678,'2026-11-30 06:39:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1679,'2026-11-30 06:39:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1684,'2026-11-30 06:39:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1686,'2026-11-30 06:39:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1688,'2026-11-30 06:39:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1689,'2026-11-30 06:39:14',1196,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1690,'2026-11-30 06:39:14',1197,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1691,'2026-11-30 06:39:15',1198,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1692,'2026-11-30 06:39:15',1199,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1693,'2026-11-30 06:39:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1699,'2026-11-30 06:39:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1706,'2026-11-30 06:39:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1713,'2026-11-30 06:39:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1719,'2026-11-30 06:39:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1725,'2026-11-30 06:39:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1731,'2026-11-30 06:39:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1744,'2026-11-30 06:39:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1746,'2026-11-30 06:39:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1747,'2026-11-30 06:39:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1748,'2026-11-30 06:39:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1749,'2026-11-30 06:39:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1750,'2026-11-30 06:39:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1751,'2026-11-30 06:39:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1752,'2026-11-30 06:39:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1753,'2026-11-30 06:39:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1754,'2026-11-30 06:39:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1755,'2026-11-30 06:39:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1756,'2026-11-30 06:55:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1762,'2026-11-30 06:56:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1768,'2026-11-30 07:04:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1774,'2026-11-30 07:04:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1780,'2026-11-30 07:05:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1786,'2026-11-30 07:05:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1792,'2026-11-30 07:06:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1798,'2026-11-30 07:39:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1804,'2026-11-30 07:40:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1805,'2026-11-30 07:40:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1811,'2026-11-30 07:40:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1816,'2026-11-30 07:40:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1818,'2026-11-30 07:40:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1820,'2026-11-30 07:40:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1821,'2026-11-30 07:40:31',1303,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1822,'2026-11-30 07:40:31',1304,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1823,'2026-11-30 07:40:31',1305,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1824,'2026-11-30 07:40:32',1306,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1825,'2026-11-30 07:40:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1831,'2026-11-30 07:40:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1838,'2026-11-30 07:40:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1845,'2026-11-30 07:40:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1851,'2026-11-30 07:40:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1857,'2026-11-30 07:40:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1863,'2026-11-30 07:40:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1876,'2026-11-30 07:40:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1878,'2026-11-30 07:40:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1879,'2026-11-30 07:40:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1880,'2026-11-30 07:40:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1881,'2026-11-30 07:40:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1882,'2026-11-30 07:40:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1883,'2026-11-30 07:40:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1884,'2026-11-30 07:40:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1885,'2026-11-30 07:40:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1886,'2026-11-30 07:40:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1887,'2026-11-30 07:40:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1888,'2026-11-30 07:42:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1894,'2026-11-30 07:42:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1895,'2026-11-30 11:15:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1896,'2026-11-30 11:15:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1902,'2026-11-30 11:15:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1907,'2026-11-30 11:15:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1909,'2026-11-30 11:15:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1911,'2026-11-30 11:15:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1912,'2026-11-30 11:15:57',1375,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1913,'2026-11-30 11:15:57',1376,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1914,'2026-11-30 11:15:57',1377,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1915,'2026-11-30 11:15:57',1378,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1916,'2026-11-30 11:15:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1922,'2026-11-30 11:15:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1929,'2026-11-30 11:16:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1936,'2026-11-30 11:16:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1942,'2026-11-30 11:16:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1948,'2026-11-30 11:16:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1954,'2026-11-30 11:16:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1967,'2026-11-30 11:16:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1969,'2026-11-30 11:16:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1970,'2026-11-30 11:16:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1971,'2026-11-30 11:16:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1972,'2026-11-30 11:16:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1973,'2026-11-30 11:16:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1974,'2026-11-30 11:16:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1975,'2026-11-30 11:16:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1976,'2026-11-30 11:16:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1977,'2026-11-30 11:16:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1978,'2026-11-30 11:16:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1979,'2026-11-30 11:18:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1980,'2026-11-30 12:19:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1984,'2026-11-30 12:21:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1988,'2026-11-30 12:22:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1992,'2026-11-30 12:23:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(1996,'2026-11-30 12:23:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2000,'2026-11-30 12:23:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2006,'2026-11-30 12:23:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2010,'2026-11-30 12:24:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2015,'2026-11-30 12:24:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2017,'2026-11-30 12:24:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2019,'2026-11-30 12:24:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2020,'2026-11-30 12:24:04',1482,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2021,'2026-11-30 12:24:04',1483,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2022,'2026-11-30 12:24:04',1484,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2023,'2026-11-30 12:24:04',1485,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2024,'2026-11-30 12:24:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2030,'2026-11-30 12:24:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2037,'2026-11-30 12:24:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2044,'2026-11-30 12:24:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2050,'2026-11-30 12:24:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2056,'2026-11-30 12:24:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2062,'2026-11-30 12:24:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2075,'2026-11-30 12:24:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2077,'2026-11-30 12:24:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2078,'2026-11-30 12:24:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2079,'2026-11-30 12:24:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2080,'2026-11-30 12:40:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2081,'2026-11-30 12:41:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2087,'2026-11-30 12:41:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2091,'2026-11-30 12:42:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2095,'2026-11-30 12:42:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2099,'2026-11-30 12:43:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2105,'2026-11-30 12:43:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2109,'2026-11-30 12:43:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2114,'2026-11-30 12:43:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2116,'2026-11-30 12:43:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2118,'2026-11-30 12:43:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2119,'2026-11-30 12:43:24',1569,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2120,'2026-11-30 12:43:24',1570,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2121,'2026-11-30 12:43:24',1571,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2122,'2026-11-30 12:43:24',1572,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2123,'2026-11-30 12:43:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2129,'2026-11-30 12:43:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2136,'2026-11-30 12:43:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2143,'2026-11-30 12:43:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2149,'2026-11-30 12:43:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2155,'2026-11-30 12:43:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2161,'2026-11-30 12:43:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2174,'2026-11-30 12:43:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2176,'2026-11-30 12:43:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2177,'2026-11-30 12:43:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2178,'2026-11-30 12:43:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2179,'2026-11-30 12:43:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2180,'2026-11-30 12:43:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2181,'2026-11-30 12:43:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2182,'2026-11-30 12:43:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2183,'2026-11-30 12:43:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2184,'2026-11-30 12:43:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2185,'2026-11-30 12:43:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2186,'2026-11-30 12:48:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2190,'2026-11-30 12:48:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2194,'2026-11-30 12:49:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2198,'2026-11-30 12:50:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2202,'2026-11-30 12:50:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2208,'2026-11-30 12:50:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2212,'2026-11-30 12:50:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2217,'2026-11-30 12:50:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2219,'2026-11-30 12:50:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2221,'2026-11-30 12:50:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2222,'2026-11-30 12:50:40',1656,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2223,'2026-11-30 12:50:40',1657,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2224,'2026-11-30 12:50:41',1658,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2225,'2026-11-30 12:50:41',1659,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2226,'2026-11-30 12:50:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2232,'2026-11-30 12:50:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2239,'2026-11-30 12:50:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2246,'2026-11-30 12:50:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2252,'2026-11-30 12:50:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2258,'2026-11-30 12:50:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2264,'2026-11-30 12:50:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2277,'2026-11-30 12:50:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2279,'2026-11-30 12:50:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2280,'2026-11-30 12:50:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2281,'2026-11-30 12:50:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2282,'2026-11-30 12:50:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2283,'2026-11-30 12:50:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2284,'2026-11-30 12:50:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2285,'2026-11-30 12:50:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2286,'2026-11-30 12:50:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2287,'2026-11-30 12:50:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2288,'2026-11-30 12:51:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2289,'2026-11-30 13:51:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2293,'2026-11-30 13:52:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2299,'2026-11-30 13:52:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2303,'2026-11-30 13:52:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2308,'2026-11-30 13:52:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2310,'2026-11-30 13:52:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2312,'2026-11-30 13:52:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2313,'2026-11-30 13:52:19',1731,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2314,'2026-11-30 13:52:19',1732,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2315,'2026-11-30 13:52:20',1733,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2316,'2026-11-30 13:52:20',1734,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2317,'2026-11-30 13:52:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2323,'2026-11-30 13:52:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2330,'2026-11-30 13:52:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2337,'2026-11-30 13:52:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2343,'2026-11-30 13:52:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2349,'2026-11-30 13:52:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2355,'2026-11-30 13:52:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2368,'2026-11-30 13:52:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2370,'2026-11-30 13:52:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2371,'2026-11-30 13:52:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2372,'2026-11-30 13:52:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2373,'2026-11-30 13:52:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2374,'2026-11-30 13:52:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2375,'2026-11-30 13:52:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2376,'2026-11-30 13:52:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2377,'2026-11-30 13:52:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2378,'2026-11-30 13:52:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2379,'2026-11-30 13:52:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2380,'2026-11-30 17:16:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2383,'2026-11-30 17:19:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2386,'2026-11-30 17:20:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2389,'2026-11-30 17:21:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2392,'2026-11-30 17:22:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2393,'2026-11-30 17:22:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2399,'2026-11-30 17:22:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2403,'2026-11-30 17:22:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2406,'2026-11-30 17:22:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2411,'2026-11-30 17:22:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2413,'2026-11-30 17:22:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2415,'2026-11-30 17:22:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2416,'2026-11-30 17:22:36',1812,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2417,'2026-11-30 17:22:36',1813,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2418,'2026-11-30 17:22:36',1814,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2419,'2026-11-30 17:22:36',1815,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2420,'2026-11-30 17:22:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2426,'2026-11-30 17:22:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2433,'2026-11-30 17:22:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2440,'2026-11-30 17:22:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2446,'2026-11-30 17:22:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2452,'2026-11-30 17:22:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2458,'2026-11-30 17:22:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2471,'2026-11-30 17:22:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2473,'2026-11-30 17:22:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2474,'2026-11-30 17:22:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2475,'2026-11-30 17:22:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2476,'2026-11-30 17:22:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2477,'2026-11-30 17:22:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2478,'2026-11-30 17:22:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2479,'2026-11-30 17:22:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2480,'2026-11-30 17:22:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2481,'2026-11-30 17:22:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2482,'2026-11-30 17:22:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2483,'2026-11-30 17:23:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2484,'2026-11-30 17:24:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2485,'2026-11-30 17:24:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2491,'2026-11-30 17:24:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2495,'2026-11-30 17:24:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2498,'2026-11-30 17:24:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2503,'2026-11-30 17:24:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2505,'2026-11-30 17:24:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2507,'2026-11-30 17:24:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2508,'2026-11-30 17:24:21',1885,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2509,'2026-11-30 17:24:21',1886,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2510,'2026-11-30 17:24:22',1887,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2511,'2026-11-30 17:24:22',1888,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2512,'2026-11-30 17:24:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2518,'2026-11-30 17:24:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2525,'2026-11-30 17:24:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2532,'2026-11-30 17:24:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2538,'2026-11-30 17:24:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2544,'2026-11-30 17:24:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2550,'2026-11-30 17:24:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2563,'2026-11-30 17:24:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2565,'2026-11-30 17:24:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2566,'2026-11-30 17:24:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2567,'2026-11-30 17:24:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2568,'2026-11-30 17:24:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2569,'2026-11-30 17:24:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2570,'2026-11-30 17:24:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2571,'2026-11-30 17:24:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2572,'2026-11-30 17:24:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2573,'2026-11-30 17:24:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2574,'2026-11-30 17:24:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2575,'2026-11-30 17:26:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2578,'2026-11-30 17:26:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2579,'2026-11-30 17:26:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2585,'2026-11-30 17:26:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2589,'2026-11-30 17:26:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2592,'2026-11-30 17:26:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2597,'2026-11-30 17:26:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2599,'2026-11-30 17:26:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2601,'2026-11-30 17:26:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2602,'2026-11-30 17:26:32',1960,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2603,'2026-11-30 17:26:32',1961,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2604,'2026-11-30 17:26:32',1962,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2605,'2026-11-30 17:26:32',1963,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2606,'2026-11-30 17:26:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2612,'2026-11-30 17:26:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2619,'2026-11-30 17:26:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2626,'2026-11-30 17:26:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2632,'2026-11-30 17:26:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2638,'2026-11-30 17:26:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2644,'2026-11-30 17:26:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2657,'2026-11-30 17:26:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2659,'2026-11-30 17:26:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2660,'2026-11-30 17:26:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2661,'2026-11-30 17:26:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2662,'2026-11-30 17:26:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2663,'2026-11-30 17:26:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2664,'2026-11-30 17:26:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2665,'2026-11-30 17:26:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2666,'2026-11-30 17:26:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2667,'2026-11-30 17:26:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2668,'2026-11-30 17:26:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2669,'2026-11-30 17:51:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2672,'2026-11-30 17:51:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2673,'2026-11-30 17:51:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2679,'2026-11-30 17:51:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2683,'2026-11-30 17:51:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2686,'2026-11-30 17:51:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2691,'2026-11-30 17:51:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2693,'2026-11-30 17:51:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2695,'2026-11-30 17:51:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2696,'2026-11-30 17:51:44',2035,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2697,'2026-11-30 17:51:44',2036,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2698,'2026-11-30 17:51:45',2037,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2699,'2026-11-30 17:51:45',2038,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2700,'2026-11-30 17:51:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2706,'2026-11-30 17:51:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2713,'2026-11-30 17:51:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2720,'2026-11-30 17:51:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2726,'2026-11-30 17:51:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2732,'2026-11-30 17:51:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2738,'2026-11-30 17:51:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2751,'2026-11-30 17:51:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2753,'2026-11-30 17:52:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2754,'2026-11-30 17:52:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2755,'2026-11-30 17:52:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2756,'2026-11-30 17:52:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2757,'2026-11-30 17:52:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2758,'2026-11-30 17:52:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2759,'2026-11-30 17:52:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2760,'2026-11-30 17:52:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2761,'2026-11-30 17:52:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2762,'2026-11-30 17:52:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2763,'2026-11-30 17:58:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2766,'2026-11-30 19:05:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2768,'2026-11-30 19:06:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2770,'2026-11-30 19:06:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2772,'2026-11-30 19:57:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2774,'2026-11-30 20:58:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2776,'2026-11-30 20:59:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2777,'2026-11-30 20:59:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2783,'2026-11-30 20:59:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2787,'2026-11-30 20:59:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2790,'2026-11-30 20:59:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2792,'2026-11-30 20:59:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2797,'2026-11-30 20:59:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2799,'2026-11-30 21:00:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2801,'2026-11-30 21:00:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2802,'2026-11-30 21:00:02',2138,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2803,'2026-11-30 21:00:02',2139,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2804,'2026-11-30 21:00:03',2140,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2805,'2026-11-30 21:00:03',2141,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2806,'2026-11-30 21:00:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2812,'2026-11-30 21:00:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2819,'2026-11-30 21:00:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2826,'2026-11-30 21:00:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2832,'2026-11-30 21:00:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2838,'2026-11-30 21:00:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2844,'2026-11-30 21:00:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2857,'2026-11-30 21:00:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2859,'2026-11-30 21:00:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2860,'2026-11-30 21:00:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2861,'2026-11-30 21:00:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2862,'2026-11-30 21:00:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2863,'2026-11-30 21:00:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2864,'2026-11-30 21:00:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2865,'2026-11-30 21:00:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2866,'2026-11-30 21:00:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2867,'2026-11-30 21:00:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2868,'2026-11-30 21:00:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2869,'2026-11-30 21:01:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2871,'2026-11-30 21:18:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2872,'2026-11-30 21:18:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2878,'2026-11-30 21:18:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2882,'2026-11-30 21:18:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2885,'2026-11-30 21:18:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2887,'2026-11-30 21:18:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2892,'2026-11-30 21:18:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2894,'2026-11-30 21:18:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2896,'2026-11-30 21:18:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2897,'2026-11-30 21:18:14',2221,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2898,'2026-11-30 21:18:14',2222,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2899,'2026-11-30 21:18:14',2223,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2900,'2026-11-30 21:18:15',2224,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2901,'2026-11-30 21:18:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2907,'2026-11-30 21:18:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2914,'2026-11-30 21:18:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2921,'2026-11-30 21:18:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2927,'2026-11-30 21:18:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2933,'2026-11-30 21:18:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2939,'2026-11-30 21:18:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2952,'2026-11-30 21:18:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2954,'2026-11-30 21:18:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2955,'2026-11-30 21:18:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2956,'2026-11-30 21:18:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2957,'2026-11-30 21:18:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2958,'2026-11-30 21:18:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2959,'2026-11-30 21:18:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2960,'2026-11-30 21:18:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2961,'2026-11-30 21:18:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2962,'2026-11-30 21:18:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2963,'2026-11-30 21:18:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2964,'2026-11-30 21:18:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2965,'2026-12-01 00:10:47',2271,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2966,'2026-12-01 00:10:48',2274,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2967,'2026-12-01 00:10:48',2275,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2968,'2026-12-01 00:10:48',2276,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2969,'2026-12-01 00:11:34',2277,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2970,'2026-12-01 00:11:34',2279,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2971,'2026-12-01 00:11:34',2280,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2972,'2026-12-01 00:11:34',2281,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2973,'2026-12-01 00:11:35',2282,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2974,'2026-12-01 00:12:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2975,'2026-12-01 00:12:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2981,'2026-12-01 00:12:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2985,'2026-12-01 00:12:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2988,'2026-12-01 00:12:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2990,'2026-12-01 00:12:44',2299,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2991,'2026-12-01 00:12:44',2301,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2992,'2026-12-01 00:12:44',2302,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2993,'2026-12-01 00:12:44',2303,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2994,'2026-12-01 00:12:44',2304,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(2995,'2026-12-01 00:12:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3000,'2026-12-01 00:12:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3002,'2026-12-01 00:12:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3004,'2026-12-01 00:12:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3005,'2026-12-01 00:12:50',2317,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3006,'2026-12-01 00:12:50',2318,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3007,'2026-12-01 00:12:50',2319,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3008,'2026-12-01 00:12:50',2320,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3009,'2026-12-01 00:12:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3015,'2026-12-01 00:12:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3022,'2026-12-01 00:12:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3029,'2026-12-01 00:12:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3035,'2026-12-01 00:12:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3041,'2026-12-01 00:13:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3047,'2026-12-01 00:13:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3060,'2026-12-01 00:13:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3062,'2026-12-01 00:13:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3063,'2026-12-01 00:13:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3064,'2026-12-01 00:13:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3065,'2026-12-01 00:13:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3066,'2026-12-01 00:13:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3067,'2026-12-01 00:13:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3068,'2026-12-01 00:13:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3069,'2026-12-01 00:13:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3070,'2026-12-01 00:13:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3071,'2026-12-01 00:13:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3072,'2026-12-01 00:13:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3073,'2026-12-01 00:14:05',2367,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3074,'2026-12-01 00:14:05',2369,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3075,'2026-12-01 00:14:05',2370,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3076,'2026-12-01 00:14:05',2371,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3077,'2026-12-01 00:14:05',2372,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3078,'2026-12-01 00:14:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3079,'2026-12-01 00:14:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3085,'2026-12-01 00:14:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3089,'2026-12-01 00:14:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3092,'2026-12-01 00:14:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3094,'2026-12-01 00:14:23',2389,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3095,'2026-12-01 00:14:24',2391,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3096,'2026-12-01 00:14:24',2392,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3097,'2026-12-01 00:14:24',2393,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3098,'2026-12-01 00:14:24',2394,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3099,'2026-12-01 00:14:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3104,'2026-12-01 00:14:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3106,'2026-12-01 00:14:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3108,'2026-12-01 00:14:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3109,'2026-12-01 00:14:29',2407,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3110,'2026-12-01 00:14:29',2408,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3111,'2026-12-01 00:14:30',2409,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3112,'2026-12-01 00:14:30',2410,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3113,'2026-12-01 00:14:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3119,'2026-12-01 00:14:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3126,'2026-12-01 00:14:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3133,'2026-12-01 00:14:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3139,'2026-12-01 00:14:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3145,'2026-12-01 00:14:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3151,'2026-12-01 00:14:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3164,'2026-12-01 00:14:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3166,'2026-12-01 00:14:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3167,'2026-12-01 00:14:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3168,'2026-12-01 00:14:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3169,'2026-12-01 00:14:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3170,'2026-12-01 00:14:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3171,'2026-12-01 00:14:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3172,'2026-12-01 00:14:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3173,'2026-12-01 00:14:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3174,'2026-12-01 00:14:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3175,'2026-12-01 00:14:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3176,'2026-12-01 00:15:25',2457,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3177,'2026-12-01 00:15:26',2459,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3178,'2026-12-01 00:15:26',2460,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3179,'2026-12-01 00:15:26',2461,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3180,'2026-12-01 00:15:26',2462,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3181,'2026-12-01 00:16:22',2463,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3182,'2026-12-01 00:16:22',2465,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3183,'2026-12-01 00:16:22',2466,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3184,'2026-12-01 00:16:22',2467,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3185,'2026-12-01 00:16:22',2468,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3186,'2026-12-01 00:16:59',2470,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3187,'2026-12-01 00:16:59',2472,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3188,'2026-12-01 00:16:59',2473,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3189,'2026-12-01 00:16:59',2474,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3190,'2026-12-01 00:16:59',2475,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3191,'2026-12-01 00:17:38',2476,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3192,'2026-12-01 00:17:38',2478,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3193,'2026-12-01 00:17:38',2479,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3194,'2026-12-01 00:17:38',2480,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3195,'2026-12-01 00:17:38',2481,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3196,'2026-12-01 00:17:38',2482,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3197,'2026-12-01 00:17:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3198,'2026-12-01 00:17:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3204,'2026-12-01 00:17:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3208,'2026-12-01 00:17:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3211,'2026-12-01 00:17:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3213,'2026-12-01 00:17:56',2499,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3214,'2026-12-01 00:17:57',2501,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3215,'2026-12-01 00:17:57',2502,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3216,'2026-12-01 00:17:57',2503,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3217,'2026-12-01 00:17:57',2504,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3218,'2026-12-01 00:17:57',2505,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3219,'2026-12-01 00:17:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3224,'2026-12-01 00:17:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3226,'2026-12-01 00:18:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3228,'2026-12-01 00:18:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3229,'2026-12-01 00:18:03',2518,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3230,'2026-12-01 00:18:03',2519,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3231,'2026-12-01 00:18:03',2520,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3232,'2026-12-01 00:18:03',2521,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3233,'2026-12-01 00:18:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3239,'2026-12-01 00:18:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3246,'2026-12-01 00:18:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3253,'2026-12-01 00:18:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3259,'2026-12-01 00:18:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3265,'2026-12-01 00:18:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3271,'2026-12-01 00:18:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3284,'2026-12-01 00:18:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3286,'2026-12-01 00:18:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3287,'2026-12-01 00:18:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3288,'2026-12-01 00:18:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3289,'2026-12-01 00:18:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3290,'2026-12-01 00:18:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3291,'2026-12-01 00:18:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3292,'2026-12-01 00:18:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3293,'2026-12-01 00:18:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3294,'2026-12-01 00:18:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3295,'2026-12-01 00:18:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3296,'2026-12-01 01:03:18',2568,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3297,'2026-12-01 01:03:18',2571,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3298,'2026-12-01 01:03:18',2569,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3299,'2026-12-01 01:07:07',2584,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3300,'2026-12-01 01:07:08',2587,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3301,'2026-12-01 01:07:08',2585,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3302,'2026-12-01 01:07:08',2586,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3303,'2026-12-01 01:07:34',2588,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3304,'2026-12-01 01:07:34',2591,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3305,'2026-12-01 01:07:34',2589,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3306,'2026-12-01 01:07:34',2590,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3307,'2026-12-01 01:08:07',2592,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3308,'2026-12-01 01:08:07',2595,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3309,'2026-12-01 01:08:07',2593,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3310,'2026-12-01 01:08:07',2594,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3311,'2026-12-01 01:09:13',2596,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3312,'2026-12-01 01:09:13',2599,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3313,'2026-12-01 01:09:13',2597,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3314,'2026-12-01 01:09:13',2598,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3315,'2026-12-01 01:09:51',2600,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3316,'2026-12-01 01:09:51',2603,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3317,'2026-12-01 01:09:51',2601,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3318,'2026-12-01 01:09:51',2602,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3319,'2026-12-01 01:10:46',2604,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3320,'2026-12-01 01:10:46',2607,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3321,'2026-12-01 01:10:46',2605,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3322,'2026-12-01 01:10:46',2606,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3323,'2026-12-01 01:11:58',2608,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3324,'2026-12-01 01:11:58',2611,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3325,'2026-12-01 01:11:58',2609,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3326,'2026-12-01 01:11:58',2610,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3327,'2026-12-01 01:13:33',2612,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3328,'2026-12-01 01:13:34',2615,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3329,'2026-12-01 01:13:34',2613,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3330,'2026-12-01 01:13:34',2614,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3331,'2026-12-01 01:14:33',2616,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3332,'2026-12-01 01:14:33',2619,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3333,'2026-12-01 01:14:33',2617,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3334,'2026-12-01 01:14:33',2618,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3335,'2026-12-01 01:15:02',2620,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3336,'2026-12-01 01:15:02',2623,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3337,'2026-12-01 01:15:02',2621,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3338,'2026-12-01 01:15:02',2622,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3339,'2026-12-01 01:15:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3340,'2026-12-01 01:15:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3346,'2026-12-01 01:15:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3350,'2026-12-01 01:15:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3353,'2026-12-01 01:15:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3355,'2026-12-01 01:15:28',2640,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3356,'2026-12-01 01:15:28',2642,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3357,'2026-12-01 01:15:29',2643,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3358,'2026-12-01 01:15:29',2644,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3359,'2026-12-01 01:15:29',2645,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3360,'2026-12-01 01:15:29',2646,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3361,'2026-12-01 01:15:30',2647,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3362,'2026-12-01 01:15:30',2650,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3363,'2026-12-01 01:15:30',2648,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3364,'2026-12-01 01:15:30',2649,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3365,'2026-12-01 01:15:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3370,'2026-12-01 01:15:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3372,'2026-12-01 01:15:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3374,'2026-12-01 01:15:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3375,'2026-12-01 01:15:35',2663,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3376,'2026-12-01 01:15:35',2664,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3377,'2026-12-01 01:15:36',2665,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3378,'2026-12-01 01:15:36',2666,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3379,'2026-12-01 01:15:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3385,'2026-12-01 01:15:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3392,'2026-12-01 01:15:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3399,'2026-12-01 01:15:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3405,'2026-12-01 01:15:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3411,'2026-12-01 01:15:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3417,'2026-12-01 01:15:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3430,'2026-12-01 01:15:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3432,'2026-12-01 01:15:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3433,'2026-12-01 01:15:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3434,'2026-12-01 01:15:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3435,'2026-12-01 01:15:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3436,'2026-12-01 01:15:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3437,'2026-12-01 01:15:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3438,'2026-12-01 01:15:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3439,'2026-12-01 01:15:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3440,'2026-12-01 01:15:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3441,'2026-12-01 01:15:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3442,'2026-12-01 01:18:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3443,'2026-12-01 01:18:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3449,'2026-12-01 01:18:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3453,'2026-12-01 01:18:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3456,'2026-12-01 01:18:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3458,'2026-12-01 01:18:11',2729,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3459,'2026-12-01 01:18:11',2731,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3460,'2026-12-01 01:18:11',2732,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3461,'2026-12-01 01:18:11',2733,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3462,'2026-12-01 01:18:11',2734,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3463,'2026-12-01 01:18:11',2735,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3464,'2026-12-01 01:18:12',2736,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3465,'2026-12-01 01:18:12',2739,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3466,'2026-12-01 01:18:12',2737,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3467,'2026-12-01 01:18:12',2738,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3468,'2026-12-01 01:18:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3473,'2026-12-01 01:18:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3475,'2026-12-01 01:18:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3477,'2026-12-01 01:18:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3478,'2026-12-01 01:18:18',2752,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3479,'2026-12-01 01:18:18',2753,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3480,'2026-12-01 01:18:18',2754,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3481,'2026-12-01 01:18:18',2755,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3482,'2026-12-01 01:18:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3488,'2026-12-01 01:18:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3495,'2026-12-01 01:18:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3502,'2026-12-01 01:18:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3508,'2026-12-01 01:18:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3514,'2026-12-01 01:18:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3520,'2026-12-01 01:18:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3533,'2026-12-01 01:18:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3535,'2026-12-01 01:18:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3536,'2026-12-01 01:18:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3537,'2026-12-01 01:18:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3538,'2026-12-01 01:18:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3539,'2026-12-01 01:18:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3540,'2026-12-01 01:18:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3541,'2026-12-01 01:18:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3542,'2026-12-01 01:18:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3543,'2026-12-01 01:18:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3544,'2026-12-01 01:18:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3545,'2026-12-01 01:47:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3546,'2026-12-01 01:47:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3552,'2026-12-01 01:47:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3556,'2026-12-01 01:47:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3559,'2026-12-01 01:47:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3561,'2026-12-01 01:47:54',2818,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3562,'2026-12-01 01:47:54',2820,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3563,'2026-12-01 01:47:54',2821,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3564,'2026-12-01 01:47:54',2822,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3565,'2026-12-01 01:47:54',2823,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3566,'2026-12-01 01:47:54',2824,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3567,'2026-12-01 01:47:55',2825,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3568,'2026-12-01 01:47:55',2828,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3569,'2026-12-01 01:47:55',2826,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3570,'2026-12-01 01:47:55',2827,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3571,'2026-12-01 01:47:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3576,'2026-12-01 01:47:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3578,'2026-12-01 01:48:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3580,'2026-12-01 01:48:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3581,'2026-12-01 01:48:02',2841,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3582,'2026-12-01 01:48:02',2842,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3583,'2026-12-01 01:48:02',2843,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3584,'2026-12-01 01:48:02',2844,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3585,'2026-12-01 01:48:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3591,'2026-12-01 01:48:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3598,'2026-12-01 01:48:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3605,'2026-12-01 01:48:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3611,'2026-12-01 01:48:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3617,'2026-12-01 01:48:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3623,'2026-12-01 01:48:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3636,'2026-12-01 01:48:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3638,'2026-12-01 01:48:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3639,'2026-12-01 01:48:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3640,'2026-12-01 01:48:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3641,'2026-12-01 01:48:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3642,'2026-12-01 01:48:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3643,'2026-12-01 01:48:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3644,'2026-12-01 01:48:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3645,'2026-12-01 01:48:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3646,'2026-12-01 01:48:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3647,'2026-12-01 01:48:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3648,'2026-12-01 02:18:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3649,'2026-12-01 02:18:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3655,'2026-12-01 02:18:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3659,'2026-12-01 02:18:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3662,'2026-12-01 02:18:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3664,'2026-12-01 02:18:14',2907,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3665,'2026-12-01 02:18:14',2909,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3666,'2026-12-01 02:18:14',2910,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3667,'2026-12-01 02:18:14',2911,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3668,'2026-12-01 02:18:15',2912,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3669,'2026-12-01 02:18:15',2913,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3670,'2026-12-01 02:18:15',2914,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3671,'2026-12-01 02:18:15',2917,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3672,'2026-12-01 02:18:15',2915,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3673,'2026-12-01 02:18:16',2916,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3674,'2026-12-01 02:18:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3679,'2026-12-01 02:18:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3681,'2026-12-01 02:18:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3683,'2026-12-01 02:18:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3684,'2026-12-01 02:18:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3690,'2026-12-01 02:18:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3697,'2026-12-01 02:18:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3704,'2026-12-01 02:18:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3710,'2026-12-01 02:18:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3716,'2026-12-01 02:18:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3722,'2026-12-01 02:18:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3735,'2026-12-01 02:18:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3737,'2026-12-01 02:18:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3738,'2026-12-01 02:18:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3739,'2026-12-01 02:18:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3740,'2026-12-01 02:18:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3741,'2026-12-01 02:18:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3742,'2026-12-01 02:18:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3743,'2026-12-01 02:18:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3744,'2026-12-01 02:18:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3745,'2026-12-01 02:18:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3746,'2026-12-01 02:18:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3747,'2026-12-01 02:20:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3752,'2026-12-01 02:20:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3758,'2026-12-01 02:21:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3759,'2026-12-01 02:21:15',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3765,'2026-12-01 02:21:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3769,'2026-12-01 02:21:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3772,'2026-12-01 02:21:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3774,'2026-12-01 02:21:22',3002,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3775,'2026-12-01 02:21:22',3004,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3776,'2026-12-01 02:21:22',3005,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3777,'2026-12-01 02:21:22',3006,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3778,'2026-12-01 02:21:22',3007,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3779,'2026-12-01 02:21:22',3008,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3780,'2026-12-01 02:21:23',3009,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3781,'2026-12-01 02:21:23',3012,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3782,'2026-12-01 02:21:23',3010,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3783,'2026-12-01 02:21:23',3011,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3784,'2026-12-01 02:21:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3789,'2026-12-01 02:21:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3791,'2026-12-01 02:21:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3793,'2026-12-01 02:21:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3794,'2026-12-01 02:21:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3800,'2026-12-01 02:21:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3807,'2026-12-01 02:21:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3814,'2026-12-01 02:21:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3820,'2026-12-01 02:21:41',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3826,'2026-12-01 02:21:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3832,'2026-12-01 02:21:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3845,'2026-12-01 02:21:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3847,'2026-12-01 02:21:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3848,'2026-12-01 02:21:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3849,'2026-12-01 02:21:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3850,'2026-12-01 02:21:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3851,'2026-12-01 02:21:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3852,'2026-12-01 02:21:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3853,'2026-12-01 02:21:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3854,'2026-12-01 02:21:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3855,'2026-12-01 02:21:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3856,'2026-12-01 02:21:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3857,'2026-12-01 02:23:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3858,'2026-12-01 02:25:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3859,'2026-12-01 02:27:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3860,'2026-12-01 02:28:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3861,'2026-12-01 02:28:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3862,'2026-12-01 02:28:26',3072,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3863,'2026-12-01 02:28:26',3080,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3864,'2026-12-01 02:28:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3865,'2026-12-01 02:28:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3866,'2026-12-01 02:28:26',3074,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3869,'2026-12-01 02:28:26',3077,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3878,'2026-12-01 02:29:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3879,'2026-12-01 02:29:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3885,'2026-12-01 02:29:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3889,'2026-12-01 02:29:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3892,'2026-12-01 02:29:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3894,'2026-12-01 02:29:25',3102,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3895,'2026-12-01 02:29:25',3104,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3896,'2026-12-01 02:29:25',3105,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3897,'2026-12-01 02:29:25',3106,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3898,'2026-12-01 02:29:26',3107,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3899,'2026-12-01 02:29:26',3108,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3900,'2026-12-01 02:29:26',3109,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3901,'2026-12-01 02:29:27',3112,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3902,'2026-12-01 02:29:27',3110,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3903,'2026-12-01 02:29:27',3111,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3904,'2026-12-01 02:29:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3909,'2026-12-01 02:29:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3911,'2026-12-01 02:29:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3913,'2026-12-01 02:29:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3914,'2026-12-01 02:29:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3920,'2026-12-01 02:29:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3927,'2026-12-01 02:29:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3934,'2026-12-01 02:29:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3940,'2026-12-01 02:29:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3946,'2026-12-01 02:29:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3952,'2026-12-01 02:29:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3965,'2026-12-01 02:29:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3967,'2026-12-01 02:29:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3968,'2026-12-01 02:29:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3969,'2026-12-01 02:29:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3970,'2026-12-01 02:29:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3971,'2026-12-01 02:29:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3972,'2026-12-01 02:29:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3973,'2026-12-01 02:29:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3974,'2026-12-01 02:29:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3975,'2026-12-01 02:29:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3976,'2026-12-01 02:29:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3977,'2026-12-01 02:30:17',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3983,'2026-12-01 02:30:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3984,'2026-12-01 02:30:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3990,'2026-12-01 02:30:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3994,'2026-12-01 02:30:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3997,'2026-12-01 02:30:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(3999,'2026-12-01 02:30:38',3193,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4000,'2026-12-01 02:30:38',3195,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4001,'2026-12-01 02:30:38',3196,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4002,'2026-12-01 02:30:38',3197,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4003,'2026-12-01 02:30:39',3198,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4004,'2026-12-01 02:30:39',3199,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4005,'2026-12-01 02:30:39',3200,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4006,'2026-12-01 02:30:39',3203,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4007,'2026-12-01 02:30:39',3201,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4008,'2026-12-01 02:30:40',3202,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4009,'2026-12-01 02:30:44',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4014,'2026-12-01 02:30:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4016,'2026-12-01 02:30:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4018,'2026-12-01 02:30:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4019,'2026-12-01 02:30:49',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4025,'2026-12-01 02:30:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4032,'2026-12-01 02:30:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4039,'2026-12-01 02:30:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4045,'2026-12-01 02:30:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4051,'2026-12-01 02:30:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4057,'2026-12-01 02:31:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4070,'2026-12-01 02:31:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4072,'2026-12-01 02:31:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4073,'2026-12-01 02:31:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4074,'2026-12-01 02:31:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4075,'2026-12-01 02:31:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4076,'2026-12-01 02:31:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4077,'2026-12-01 02:31:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4078,'2026-12-01 02:31:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4079,'2026-12-01 02:31:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4080,'2026-12-01 02:31:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4081,'2026-12-01 02:31:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4082,'2026-12-01 02:31:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4084,'2026-12-01 02:33:05',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4085,'2026-12-01 02:33:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4091,'2026-12-01 02:33:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4095,'2026-12-01 02:33:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4098,'2026-12-01 02:33:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4100,'2026-12-01 02:33:13',3280,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4101,'2026-12-01 02:33:13',3282,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4102,'2026-12-01 02:33:13',3283,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4103,'2026-12-01 02:33:13',3284,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4104,'2026-12-01 02:33:13',3285,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4105,'2026-12-01 02:33:13',3286,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4106,'2026-12-01 02:33:14',3287,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4107,'2026-12-01 02:33:14',3290,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4108,'2026-12-01 02:33:14',3288,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4109,'2026-12-01 02:33:14',3289,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4110,'2026-12-01 02:33:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4115,'2026-12-01 02:33:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4117,'2026-12-01 02:33:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4119,'2026-12-01 02:33:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4120,'2026-12-01 02:33:24',3303,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4121,'2026-12-01 02:33:24',3304,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4122,'2026-12-01 02:33:53',3305,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4123,'2026-12-01 02:33:53',3306,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4124,'2026-12-01 02:33:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4130,'2026-12-01 02:33:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4137,'2026-12-01 02:33:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4144,'2026-12-01 02:34:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4150,'2026-12-01 02:34:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4156,'2026-12-01 02:34:04',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4162,'2026-12-01 02:34:06',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4175,'2026-12-01 02:34:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4177,'2026-12-01 02:34:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4178,'2026-12-01 02:34:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4179,'2026-12-01 02:34:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4180,'2026-12-01 02:34:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4181,'2026-12-01 02:34:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4182,'2026-12-01 02:34:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4183,'2026-12-01 02:34:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4184,'2026-12-01 02:34:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4185,'2026-12-01 02:34:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4186,'2026-12-01 02:34:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4187,'2026-12-01 02:34:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4188,'2026-12-01 02:35:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4189,'2026-12-01 02:36:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4190,'2026-12-01 02:36:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4196,'2026-12-01 02:36:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4200,'2026-12-01 02:36:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4203,'2026-12-01 02:36:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4205,'2026-12-01 02:36:44',3369,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4206,'2026-12-01 02:36:44',3371,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4207,'2026-12-01 02:36:44',3372,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4208,'2026-12-01 02:36:44',3373,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4209,'2026-12-01 02:36:45',3374,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4210,'2026-12-01 02:36:45',3375,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4211,'2026-12-01 02:36:45',3376,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4212,'2026-12-01 02:36:45',3379,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4213,'2026-12-01 02:36:46',3377,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4214,'2026-12-01 02:36:46',3378,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4215,'2026-12-01 02:36:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4220,'2026-12-01 02:36:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4222,'2026-12-01 02:36:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4224,'2026-12-01 02:36:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4225,'2026-12-01 02:36:55',3392,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4226,'2026-12-01 02:36:55',3393,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4227,'2026-12-01 02:37:19',3394,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4228,'2026-12-01 02:37:19',3395,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4229,'2026-12-01 02:37:19',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4235,'2026-12-01 02:37:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4242,'2026-12-01 02:37:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4249,'2026-12-01 02:37:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4255,'2026-12-01 02:37:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4261,'2026-12-01 02:37:30',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4267,'2026-12-01 02:37:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4280,'2026-12-01 02:37:34',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4282,'2026-12-01 02:37:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4283,'2026-12-01 02:37:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4284,'2026-12-01 02:37:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4285,'2026-12-01 02:37:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4286,'2026-12-01 02:37:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4287,'2026-12-01 02:37:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4288,'2026-12-01 02:37:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4289,'2026-12-01 02:37:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4290,'2026-12-01 02:37:39',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4291,'2026-12-01 02:37:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4292,'2026-12-01 02:39:07',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4293,'2026-12-01 02:39:21',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4294,'2026-12-01 02:39:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4300,'2026-12-01 02:39:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4304,'2026-12-01 02:39:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4307,'2026-12-01 02:39:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4309,'2026-12-01 02:39:29',3458,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4310,'2026-12-01 02:39:29',3460,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4311,'2026-12-01 02:39:29',3461,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4312,'2026-12-01 02:39:29',3462,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4313,'2026-12-01 02:39:29',3463,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4314,'2026-12-01 02:39:29',3464,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4315,'2026-12-01 02:39:30',3465,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4316,'2026-12-01 02:39:30',3468,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4317,'2026-12-01 02:39:30',3466,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4318,'2026-12-01 02:39:30',3467,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4319,'2026-12-01 02:39:35',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4324,'2026-12-01 02:39:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4326,'2026-12-01 02:39:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4328,'2026-12-01 02:39:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4329,'2026-12-01 02:39:40',3481,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4330,'2026-12-01 02:39:40',3482,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4331,'2026-12-01 02:40:07',3483,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4332,'2026-12-01 02:40:07',3484,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4333,'2026-12-01 02:40:08',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4339,'2026-12-01 02:40:09',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4346,'2026-12-01 02:40:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4353,'2026-12-01 02:40:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4359,'2026-12-01 02:40:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4365,'2026-12-01 02:40:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4371,'2026-12-01 02:40:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4384,'2026-12-01 02:40:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4386,'2026-12-01 02:40:23',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4387,'2026-12-01 02:40:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4388,'2026-12-01 02:40:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4389,'2026-12-01 02:40:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4390,'2026-12-01 02:40:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4391,'2026-12-01 02:40:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4392,'2026-12-01 02:40:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4393,'2026-12-01 02:40:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4394,'2026-12-01 02:40:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4395,'2026-12-01 02:40:28',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4396,'2026-12-01 09:30:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4397,'2026-12-01 09:32:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4398,'2026-12-01 10:04:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4399,'2026-12-01 10:08:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4400,'2026-12-01 10:09:12',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4401,'2026-12-01 12:31:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4406,'2026-12-01 12:31:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4408,'2026-12-01 12:31:59',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4409,'2026-12-01 12:31:59',3542,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4410,'2026-12-01 12:31:59',3543,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4411,'2026-12-01 12:32:24',3544,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4412,'2026-12-01 12:32:24',3545,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4413,'2026-12-01 12:32:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4419,'2026-12-01 12:32:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4426,'2026-12-01 16:35:59',3557,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4427,'2026-12-01 16:35:59',3560,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4428,'2026-12-01 16:35:59',3558,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4429,'2026-12-01 16:35:59',3559,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4430,'2026-12-01 16:36:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4431,'2026-12-01 16:36:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4437,'2026-12-01 16:36:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4441,'2026-12-01 16:36:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4444,'2026-12-01 16:36:31',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4446,'2026-12-01 16:36:33',3577,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4447,'2026-12-01 16:36:33',3579,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4448,'2026-12-01 16:36:33',3580,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4449,'2026-12-01 16:36:33',3581,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4450,'2026-12-01 16:36:34',3582,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4451,'2026-12-01 16:36:34',3583,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4452,'2026-12-01 16:40:08',3584,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4453,'2026-12-01 16:40:08',3586,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4454,'2026-12-01 16:40:08',3587,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4455,'2026-12-01 16:40:08',3588,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4456,'2026-12-01 16:40:08',3589,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4457,'2026-12-01 16:40:08',3590,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4458,'2026-12-01 16:40:41',3591,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4459,'2026-12-01 16:40:41',3593,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4460,'2026-12-01 16:40:41',3594,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4461,'2026-12-01 16:40:41',3595,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4462,'2026-12-01 16:40:42',3596,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4463,'2026-12-01 16:40:42',3597,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4464,'2026-12-01 16:40:43',3598,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4465,'2026-12-01 16:40:43',3601,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4466,'2026-12-01 16:40:43',3599,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4467,'2026-12-01 16:40:43',3600,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4468,'2026-12-01 20:27:32',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4469,'2026-12-01 20:27:33',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4475,'2026-12-01 20:27:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4479,'2026-12-01 20:27:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4482,'2026-12-01 20:27:38',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4484,'2026-12-01 20:27:40',3618,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4485,'2026-12-01 20:27:40',3620,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4486,'2026-12-01 20:27:40',3621,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4487,'2026-12-01 20:27:40',3622,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4488,'2026-12-01 20:27:41',3623,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4489,'2026-12-01 20:27:41',3624,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4490,'2026-12-01 20:27:41',3625,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4491,'2026-12-01 20:27:41',3628,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4492,'2026-12-01 20:27:41',3626,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4493,'2026-12-01 20:27:42',3627,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4494,'2026-12-01 20:27:47',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4499,'2026-12-01 20:27:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4501,'2026-12-01 20:27:50',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4503,'2026-12-01 20:27:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4504,'2026-12-01 20:27:52',3641,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4505,'2026-12-01 20:27:52',3642,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4506,'2026-12-01 20:28:17',3643,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4507,'2026-12-01 20:28:17',3644,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4508,'2026-12-01 20:28:18',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4514,'2026-12-01 20:28:20',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4521,'2026-12-01 20:28:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4528,'2026-12-01 20:28:24',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4534,'2026-12-01 20:28:27',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4540,'2026-12-01 20:28:29',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4546,'2026-12-01 20:30:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4552,'2026-12-01 20:32:10',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4558,'2026-12-01 20:33:57',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4559,'2026-12-01 20:33:58',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4565,'2026-12-01 20:34:01',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4569,'2026-12-01 20:34:02',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4572,'2026-12-01 20:34:03',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4574,'2026-12-01 20:34:05',3703,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4575,'2026-12-01 20:34:05',3705,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4576,'2026-12-01 20:34:05',3706,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4577,'2026-12-01 20:34:05',3707,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4578,'2026-12-01 20:34:05',3708,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4579,'2026-12-01 20:34:05',3709,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4580,'2026-12-01 20:34:06',3710,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4581,'2026-12-01 20:34:06',3713,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4582,'2026-12-01 20:34:06',3711,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4583,'2026-12-01 20:34:06',3712,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4584,'2026-12-01 20:34:11',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4589,'2026-12-01 20:34:13',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4591,'2026-12-01 20:34:14',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4593,'2026-12-01 20:34:16',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4594,'2026-12-01 20:34:16',3726,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4595,'2026-12-01 20:34:16',3727,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4596,'2026-12-01 20:34:35',3728,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4597,'2026-12-01 20:34:35',3729,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4598,'2026-12-01 20:34:36',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4604,'2026-12-01 20:34:37',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4611,'2026-12-01 20:34:40',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4618,'2026-12-01 20:34:42',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4624,'2026-12-01 20:34:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4630,'2026-12-01 20:34:46',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4636,'2026-12-01 20:34:48',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4649,'2026-12-01 20:34:51',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4651,'2026-12-01 20:34:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4652,'2026-12-01 20:34:52',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4653,'2026-12-01 20:34:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4654,'2026-12-01 20:34:53',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4655,'2026-12-01 20:34:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4656,'2026-12-01 20:34:54',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4657,'2026-12-01 20:34:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4658,'2026-12-01 20:34:55',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4659,'2026-12-01 20:34:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4660,'2026-12-01 20:34:56',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4661,'2026-12-01 21:52:43',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4662,'2026-12-01 22:48:45',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4663,'2026-12-01 22:48:45',3776,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4664,'2026-12-01 22:48:46',3777,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4665,'2026-12-01 22:49:03',3778,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4666,'2026-12-01 22:49:03',3779,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4667,'2026-12-02 06:48:26',1,1,'admin',0,'Login','114.122.73.92','Chrome 158.0.0.0','Linux'),
(4668,'2026-12-02 12:34:22',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4674,'2026-12-02 12:34:25',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4678,'2026-12-02 12:34:26',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4681,'2026-12-02 12:37:00',1,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4683,'2026-12-02 12:37:02',3796,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4684,'2026-12-02 12:37:02',3798,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4685,'2026-12-02 12:37:02',3799,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4686,'2026-12-02 12:37:02',3800,6,'bk',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4687,'2026-12-02 12:37:03',3801,1,'admin',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4688,'2026-12-02 12:37:03',3802,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4689,'2026-12-02 12:37:04',3803,2,'guru',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4690,'2026-12-02 12:37:04',3806,7,'bendahara',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4691,'2026-12-02 12:37:04',3804,4,'orangtua',0,'Login','127.0.0.1','Data user gagal di dapatkan',''),
(4692,'2026-12-02 12:37:04',3805,3,'siswa',0,'Login','127.0.0.1','Data user gagal di dapatkan','');
/*!40000 ALTER TABLE `log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_materi`
--

DROP TABLE IF EXISTS `log_materi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_materi` (
  `id_log` varchar(50) NOT NULL,
  `log_time` datetime NOT NULL DEFAULT current_timestamp(),
  `id_siswa` int(11) DEFAULT NULL,
  `jam_ke` int(11) NOT NULL,
  `id_materi` varchar(50) NOT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `log_type` int(11) NOT NULL,
  `log_desc` mediumtext NOT NULL,
  `text` longtext DEFAULT NULL,
  `file` longtext DEFAULT NULL,
  `nilai` varchar(3) DEFAULT NULL,
  `catatan` longtext DEFAULT NULL,
  `address` mediumtext NOT NULL,
  `agent` mediumtext NOT NULL,
  `device` mediumtext NOT NULL,
  `finish_time` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_log`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_materi`
--

LOCK TABLES `log_materi` WRITE;
/*!40000 ALTER TABLE `log_materi` DISABLE KEYS */;
/*!40000 ALTER TABLE `log_materi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `log_ujian`
--

DROP TABLE IF EXISTS `log_ujian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_ujian` (
  `id_log` int(11) NOT NULL AUTO_INCREMENT,
  `log_time` datetime NOT NULL DEFAULT current_timestamp(),
  `id_siswa` int(11) DEFAULT NULL,
  `id_jadwal` int(11) DEFAULT NULL,
  `log_type` int(11) NOT NULL,
  `log_desc` mediumtext NOT NULL,
  `address` mediumtext NOT NULL,
  `agent` mediumtext NOT NULL,
  `device` mediumtext NOT NULL,
  `reset` int(11) NOT NULL COMMENT '0=tidak reset, 1=reset',
  `finish_time` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id_log`) USING BTREE,
  KEY `idx_log_ujian_jadwal_siswa` (`id_jadwal`,`id_siswa`,`log_time`),
  KEY `idx_log_ujian_jadwal_type` (`id_jadwal`,`log_type`)
) ENGINE=InnoDB AUTO_INCREMENT=463 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_ujian`
--

LOCK TABLES `log_ujian` WRITE;
/*!40000 ALTER TABLE `log_ujian` DISABLE KEYS */;
/*!40000 ALTER TABLE `log_ujian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `login` varchar(100) NOT NULL,
  `time` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
INSERT INTO `login_attempts` VALUES
(17,'127.0.0.1','b18cd23fe',1796118044),
(18,'127.0.0.1','b18c89dad',1796118469),
(19,'114.122.73.92','superadmin',1796132710),
(20,'114.122.73.92','superadmin',1796168892);
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_ekstra`
--

DROP TABLE IF EXISTS `master_ekstra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_ekstra` (
  `id_ekstra` int(11) NOT NULL AUTO_INCREMENT,
  `nama_ekstra` varchar(100) NOT NULL,
  `kode_ekstra` varchar(20) NOT NULL,
  PRIMARY KEY (`id_ekstra`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=157 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_ekstra`
--

LOCK TABLES `master_ekstra` WRITE;
/*!40000 ALTER TABLE `master_ekstra` DISABLE KEYS */;
INSERT INTO `master_ekstra` VALUES
(1,'Pramuka','PRAM'),
(2,'Baca Tulis Al Quran','BTQ'),
(3,'Tahfidz','TFZ');
/*!40000 ALTER TABLE `master_ekstra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_guru`
--

DROP TABLE IF EXISTS `master_guru`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_guru` (
  `id_guru` int(11) NOT NULL AUTO_INCREMENT,
  `id_user` int(11) DEFAULT NULL,
  `nip` char(30) NOT NULL,
  `nama_guru` varchar(50) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `kode_guru` varchar(6) DEFAULT NULL,
  `username` varchar(50) DEFAULT NULL,
  `password` longtext DEFAULT NULL,
  `no_ktp` varchar(16) DEFAULT NULL,
  `tempat_lahir` varchar(30) DEFAULT NULL,
  `tgl_lahir` date DEFAULT NULL,
  `jenis_kelamin` varchar(10) DEFAULT NULL,
  `agama` varchar(10) DEFAULT NULL,
  `no_hp` varchar(13) DEFAULT NULL,
  `alamat_jalan` varchar(255) DEFAULT NULL,
  `rt_rw` varchar(8) DEFAULT NULL,
  `dusun` varchar(50) DEFAULT NULL,
  `kelurahan` varchar(50) DEFAULT NULL,
  `kecamatan` varchar(30) DEFAULT NULL,
  `kabupaten` varchar(30) DEFAULT NULL,
  `provinsi` varchar(30) DEFAULT NULL,
  `kode_pos` int(11) DEFAULT NULL,
  `kewarganegaraan` varchar(10) DEFAULT NULL,
  `nuptk` varchar(20) DEFAULT NULL,
  `jenis_ptk` varchar(50) DEFAULT NULL,
  `tgs_tambahan` varchar(50) DEFAULT NULL,
  `status_pegawai` varchar(50) DEFAULT NULL,
  `status_aktif` varchar(20) DEFAULT NULL,
  `status_nikah` varchar(20) DEFAULT NULL,
  `tmt` date DEFAULT NULL,
  `keahlian_isyarat` varchar(10) DEFAULT NULL,
  `npwp` varchar(16) DEFAULT NULL,
  `foto` longtext DEFAULT NULL,
  PRIMARY KEY (`id_guru`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2171 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_guru`
--

LOCK TABLES `master_guru` WRITE;
/*!40000 ALTER TABLE `master_guru` DISABLE KEYS */;
INSERT INTO `master_guru` VALUES
(2168,NULL,'B180001','Guru Matematika Impian',NULL,NULL,'demo.guru1','$2y$10$Fn4Z2VnN/6BES.B.FkmdKeOz/SpHaKAO16UvTKjCJkjes5JCTxQ1e',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'aktif',NULL,NULL,NULL,NULL,NULL),
(2169,NULL,'B180002','Guru Fisika Impian',NULL,NULL,'demo.guru2','$2y$10$gVJS8rCqrfsLuIarohOdZuxzPYTTUL07R9Qaw5ceKReuoM9DRiTmu',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'aktif',NULL,NULL,NULL,NULL,NULL),
(2170,NULL,'B180003','Wali Kelas Impian',NULL,NULL,'demo.guru3','$2y$10$5YymJox3Xdj2QHGsZlYg6OqQrC8flahgAzS/Q/JxRb3GO/vHESgjm',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'aktif',NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `master_guru` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_hari_efektif`
--

DROP TABLE IF EXISTS `master_hari_efektif`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_hari_efektif` (
  `id_hari_efektif` int(11) NOT NULL AUTO_INCREMENT,
  `jml_hari_efektif` int(11) NOT NULL,
  PRIMARY KEY (`id_hari_efektif`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_hari_efektif`
--

LOCK TABLES `master_hari_efektif` WRITE;
/*!40000 ALTER TABLE `master_hari_efektif` DISABLE KEYS */;
/*!40000 ALTER TABLE `master_hari_efektif` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_jurusan`
--

DROP TABLE IF EXISTS `master_jurusan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_jurusan` (
  `id_jurusan` int(11) NOT NULL AUTO_INCREMENT,
  `nama_jurusan` varchar(30) NOT NULL,
  `kode_jurusan` varchar(10) DEFAULT NULL,
  `mapel_peminatan` longtext DEFAULT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `deletable` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id_jurusan`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=56 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_jurusan`
--

LOCK TABLES `master_jurusan` WRITE;
/*!40000 ALTER TABLE `master_jurusan` DISABLE KEYS */;
/*!40000 ALTER TABLE `master_jurusan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_kelas`
--

DROP TABLE IF EXISTS `master_kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_kelas` (
  `id_kelas` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `nama_kelas` varchar(30) NOT NULL,
  `kode_kelas` varchar(20) DEFAULT NULL,
  `jurusan_id` int(11) DEFAULT NULL,
  `level_id` int(11) NOT NULL,
  `guru_id` int(11) DEFAULT NULL,
  `siswa_id` int(11) DEFAULT NULL,
  `jumlah_siswa` longtext DEFAULT NULL,
  `set_siswa` varchar(1) DEFAULT '0',
  PRIMARY KEY (`id_kelas`) USING BTREE,
  KEY `index_level_Id` (`level_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=1462 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_kelas`
--

LOCK TABLES `master_kelas` WRITE;
/*!40000 ALTER TABLE `master_kelas` DISABLE KEYS */;
INSERT INTO `master_kelas` VALUES
(1458,7,2,'Sekolah Impian X-1','SI-X-1',NULL,1,NULL,NULL,NULL,'1'),
(1459,7,2,'Sekolah Impian X-2','SI-X-2',NULL,1,NULL,NULL,NULL,'1'),
(1460,7,2,'Sekolah Impian XI-IPA','SI-XI-IPA',NULL,1,NULL,NULL,NULL,'1'),
(1461,7,2,'Sekolah Impian XI-IPS','SI-XI-IPS',NULL,1,NULL,NULL,NULL,'1');
/*!40000 ALTER TABLE `master_kelas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_kelompok_mapel`
--

DROP TABLE IF EXISTS `master_kelompok_mapel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_kelompok_mapel` (
  `id_kel_mapel` int(11) NOT NULL AUTO_INCREMENT,
  `kode_kel_mapel` varchar(10) DEFAULT NULL,
  `nama_kel_mapel` varchar(100) DEFAULT NULL,
  `kategori` varchar(20) DEFAULT NULL,
  `id_parent` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_kel_mapel`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_kelompok_mapel`
--

LOCK TABLES `master_kelompok_mapel` WRITE;
/*!40000 ALTER TABLE `master_kelompok_mapel` DISABLE KEYS */;
/*!40000 ALTER TABLE `master_kelompok_mapel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_mapel`
--

DROP TABLE IF EXISTS `master_mapel`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_mapel` (
  `id_mapel` int(11) NOT NULL AUTO_INCREMENT,
  `nama_mapel` varchar(50) NOT NULL,
  `kode` varchar(20) DEFAULT NULL,
  `kelompok` varchar(5) NOT NULL DEFAULT '-',
  `bobot_p` int(11) NOT NULL DEFAULT 0,
  `bobot_k` int(11) NOT NULL DEFAULT 0,
  `jenjang` int(11) NOT NULL DEFAULT 0,
  `urutan` int(11) NOT NULL,
  `status` int(11) NOT NULL DEFAULT 1,
  `deletable` int(11) NOT NULL DEFAULT 1,
  `urutan_tampil` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_mapel`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=814 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_mapel`
--

LOCK TABLES `master_mapel` WRITE;
/*!40000 ALTER TABLE `master_mapel` DISABLE KEYS */;
INSERT INTO `master_mapel` VALUES
(811,'Matematika','MATEae','-',0,0,0,1,1,1,NULL),
(812,'Fisika','FISI2f','-',0,0,0,2,1,1,NULL),
(813,'Bahasa Indonesia','BAHA09','-',0,0,0,3,1,1,NULL);
/*!40000 ALTER TABLE `master_mapel` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_siswa`
--

DROP TABLE IF EXISTS `master_siswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_siswa` (
  `id_siswa` int(11) NOT NULL AUTO_INCREMENT,
  `nisn` int(10) unsigned zerofill NOT NULL,
  `nis` varchar(20) NOT NULL,
  `nama` varchar(50) NOT NULL,
  `jenis_kelamin` varchar(1) DEFAULT NULL,
  `username` varchar(50) NOT NULL,
  `password` mediumtext NOT NULL,
  `kelas_awal` int(11) NOT NULL,
  `tahun_masuk` varchar(30) DEFAULT NULL,
  `sekolah_asal` varchar(100) DEFAULT NULL,
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` varchar(30) DEFAULT NULL,
  `agama` varchar(10) DEFAULT NULL,
  `hp` varchar(15) DEFAULT NULL,
  `email` varchar(254) DEFAULT NULL,
  `foto` varchar(255) DEFAULT 'siswa.png',
  `anak_ke` int(11) DEFAULT NULL,
  `status_keluarga` varchar(1) DEFAULT NULL,
  `alamat` longtext DEFAULT NULL,
  `rt` varchar(5) DEFAULT NULL,
  `rw` varchar(5) DEFAULT NULL,
  `kelurahan` varchar(100) DEFAULT NULL,
  `kecamatan` varchar(100) DEFAULT NULL,
  `kabupaten` varchar(100) DEFAULT NULL,
  `provinsi` varchar(100) DEFAULT NULL,
  `kode_pos` int(11) DEFAULT NULL,
  `nama_ayah` varchar(150) DEFAULT NULL,
  `tgl_lahir_ayah` varchar(50) DEFAULT NULL,
  `pendidikan_ayah` varchar(50) DEFAULT NULL,
  `pekerjaan_ayah` varchar(100) DEFAULT NULL,
  `nohp_ayah` varchar(20) DEFAULT NULL,
  `alamat_ayah` longtext DEFAULT NULL,
  `nama_ibu` varchar(50) DEFAULT NULL,
  `tgl_lahir_ibu` varchar(50) DEFAULT NULL,
  `pendidikan_ibu` varchar(50) DEFAULT NULL,
  `pekerjaan_ibu` varchar(100) DEFAULT NULL,
  `nohp_ibu` varchar(20) DEFAULT NULL,
  `alamat_ibu` longtext DEFAULT NULL,
  `nama_wali` varchar(150) DEFAULT NULL,
  `tgl_lahir_wali` varchar(50) DEFAULT NULL,
  `pendidikan_wali` varchar(50) DEFAULT NULL,
  `pekerjaan_wali` varchar(100) DEFAULT NULL,
  `nohp_wali` varchar(20) DEFAULT NULL,
  `alamat_wali` longtext DEFAULT NULL,
  `nik` varchar(30) NOT NULL,
  `warga_negara` varchar(20) NOT NULL,
  `uid` varchar(255) NOT NULL,
  PRIMARY KEY (`id_siswa`,`uid`,`nisn`,`nis`) USING BTREE,
  UNIQUE KEY `Id_siswa_idx` (`id_siswa`) USING BTREE,
  UNIQUE KEY `uid_idx` (`uid`) USING BTREE,
  UNIQUE KEY `nisn` (`nisn`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=102127 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_siswa`
--

LOCK TABLES `master_siswa` WRITE;
/*!40000 ALTER TABLE `master_siswa` DISABLE KEYS */;
INSERT INTO `master_siswa` VALUES
(102109,1000000001,'SI0001','Siswa Impian 1',NULL,'demo.siswa001','$2y$10$pAXop6MknEdHg/TYgXeqXexeUe3HbdSJyd9FggV1KlDY0p3NQmCTm',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000001',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0001','Indonesia','demo.siswa001'),
(102110,1000000002,'SI0002','Siswa Impian 2',NULL,'demo.siswa002','$2y$10$G4z8J4JOfLZPIuU7mJZDGOTswLhojJpGSTRXRtgg8l.2aSm0pKJS.',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000002',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0002','Indonesia','demo.siswa002'),
(102111,1000000003,'SI0003','Siswa Impian 3',NULL,'demo.siswa003','$2y$10$F8kVQdu87dBCn65rv/7SjuNE/KrooQdhghfPCPkcFgj04AivKjkt2',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000003',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0003','Indonesia','demo.siswa003'),
(102112,1000000004,'SI0004','Siswa Impian 4',NULL,'demo.siswa004','$2y$10$FMOX8OrejxJW.xAE2O58g.EqGa8UISBpZclqE2Ni3YhM5L8u20TGS',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000004',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0004','Indonesia','demo.siswa004'),
(102113,1000000005,'SI0005','Siswa Impian 5',NULL,'demo.siswa005','$2y$10$eGVNbq2X9H2hljwsX5VjgeQhukr74XXZMbeiZBv/EcalhhG.WtP6i',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000005',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0005','Indonesia','demo.siswa005'),
(102114,1000000006,'SI0006','Siswa Impian 6',NULL,'demo.siswa006','$2y$10$sRm9p6s0SIas2b.lkigqsOPd.kuo.tPUVz4Re1t4FtqSiliUifHl.',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000006',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0006','Indonesia','demo.siswa006'),
(102115,1000000007,'SI0007','Siswa Impian 7',NULL,'demo.siswa007','$2y$10$3kqq1v.MXY5aORcuXJLRVeBdqx8JvNfh9cj7XUvR9HXLIaNkmOVwG',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000007',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0007','Indonesia','demo.siswa007'),
(102116,1000000008,'SI0008','Siswa Impian 8',NULL,'demo.siswa008','$2y$10$1FbxvKM5qO2zndQlaEAtKej20cdX/CGF7krY0J95WBam9COaPZryK',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000008',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0008','Indonesia','demo.siswa008'),
(102117,1000000009,'SI0009','Siswa Impian 9',NULL,'demo.siswa009','$2y$10$05P.NKYx0/hown5OHGjVb.9dAl7nrwUY8KwvcdjmWPHdhS0868wpq',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000009',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0009','Indonesia','demo.siswa009'),
(102118,1000000010,'SI0010','Siswa Impian 10',NULL,'demo.siswa010','$2y$10$5TifYv..R/Xx.TfiPzqQ5.U9fptR1dTJLWHeGVFbT1ASm0611US.2',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000010',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0010','Indonesia','demo.siswa010'),
(102119,1000000011,'SI0011','Siswa Impian 11',NULL,'demo.siswa011','$2y$10$LvdKvlbKjL0YpY6A7OqgheHUX3aTiHWz.Mx0Yk5bqDobGF1FYZm22',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000011',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0011','Indonesia','demo.siswa011'),
(102120,1000000012,'SI0012','Siswa Impian 12',NULL,'demo.siswa012','$2y$10$ra1NefFO1lFZcvXCxaGJmeB/mdP4Ttqpd95Gk24Nh9R6/B6.1PnRy',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000012',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0012','Indonesia','demo.siswa012'),
(102121,1000000013,'SI0013','Siswa Impian 13',NULL,'demo.siswa013','$2y$10$CEpaAfIl/CR4dzCgNcvNceyF4XOZ41aJRpwvvhCML3VycsIWG.ViK',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000013',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0013','Indonesia','demo.siswa013'),
(102122,1000000014,'SI0014','Siswa Impian 14',NULL,'demo.siswa014','$2y$10$dYulVbsakadpsCsTc1b8J.xPh98DBdmgLm5Qe/JQ5fOz1SwNUiMQW',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000014',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0014','Indonesia','demo.siswa014'),
(102123,1000000015,'SI0015','Siswa Impian 15',NULL,'demo.siswa015','$2y$10$FdoteQA2TDlmZkNgisqWtOa4ne8GScGtgNGJei9KVh6zKOf1Otd62',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000015',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0015','Indonesia','demo.siswa015'),
(102124,1000000016,'SI0016','Siswa Impian 16',NULL,'demo.siswa016','$2y$10$iad7Rja1W2t.8Rnnug2hGe.5e7aZgZFrvtPsE23G0bl5lTGKZre3y',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000016',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0016','Indonesia','demo.siswa016'),
(102125,1000000017,'SI0017','Siswa Impian 17',NULL,'demo.siswa017','$2y$10$LKHRv3Get3YPtKr5SMmcweDI8dpEGOzzV9ItLMgbn7LUlrMv/LcWS',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000017',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0017','Indonesia','demo.siswa017'),
(102126,1000000018,'SI0018','Siswa Impian 18',NULL,'demo.siswa018','$2y$10$ASS/.dTn0D3dwn6t15.iqe1b7oU6XQZcLX6zmP9yIGe0oUDgWxFxq',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'siswa.png',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'08123000018',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'DEMO0018','Indonesia','demo.siswa018');
/*!40000 ALTER TABLE `master_siswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_smt`
--

DROP TABLE IF EXISTS `master_smt`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_smt` (
  `id_smt` int(11) NOT NULL AUTO_INCREMENT,
  `smt` varchar(10) NOT NULL,
  `nama_smt` varchar(10) NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id_smt`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_smt`
--

LOCK TABLES `master_smt` WRITE;
/*!40000 ALTER TABLE `master_smt` DISABLE KEYS */;
INSERT INTO `master_smt` VALUES
(1,'Ganjil','I (satu)',0),
(2,'Genap','II (dua)',1);
/*!40000 ALTER TABLE `master_smt` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `master_tp`
--

DROP TABLE IF EXISTS `master_tp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `master_tp` (
  `id_tp` int(11) NOT NULL AUTO_INCREMENT,
  `tahun` varchar(20) NOT NULL,
  `active` int(11) NOT NULL,
  PRIMARY KEY (`id_tp`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=63 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `master_tp`
--

LOCK TABLES `master_tp` WRITE;
/*!40000 ALTER TABLE `master_tp` DISABLE KEYS */;
INSERT INTO `master_tp` VALUES
(3,'2022/2023',0),
(4,'2023/2024',0),
(5,'2024/2025',0),
(6,'2025/2026',0),
(7,'2026/2027',1);
/*!40000 ALTER TABLE `master_tp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `missing_home_reports`
--

DROP TABLE IF EXISTS `missing_home_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `missing_home_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `reported_by_user_id` int(10) unsigned NOT NULL,
  `last_contact_at` datetime DEFAULT NULL,
  `note` text DEFAULT NULL,
  `status` enum('active','home','resolved') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_siswa_status` (`id_siswa`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `missing_home_reports`
--

LOCK TABLES `missing_home_reports` WRITE;
/*!40000 ALTER TABLE `missing_home_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `missing_home_reports` ENABLE KEYS */;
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
-- Table structure for table `parent_blast_reads`
--

DROP TABLE IF EXISTS `parent_blast_reads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parent_blast_reads` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `blast_id` int(11) unsigned NOT NULL,
  `parent_user_id` int(10) unsigned NOT NULL,
  `read_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_blast_read` (`blast_id`,`parent_user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=38 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parent_blast_reads`
--

LOCK TABLES `parent_blast_reads` WRITE;
/*!40000 ALTER TABLE `parent_blast_reads` DISABLE KEYS */;
/*!40000 ALTER TABLE `parent_blast_reads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parent_blasts`
--

DROP TABLE IF EXISTS `parent_blasts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parent_blasts` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `sender_user_id` int(10) unsigned NOT NULL,
  `judul` varchar(200) NOT NULL,
  `pesan` text NOT NULL,
  `target_type` enum('semua','kelas','siswa') NOT NULL DEFAULT 'semua',
  `target_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pb_target` (`target_type`,`target_id`)
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parent_blasts`
--

LOCK TABLES `parent_blasts` WRITE;
/*!40000 ALTER TABLE `parent_blasts` DISABLE KEYS */;
/*!40000 ALTER TABLE `parent_blasts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parent_cs_faq`
--

DROP TABLE IF EXISTS `parent_cs_faq`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parent_cs_faq` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `kategori` varchar(60) NOT NULL DEFAULT 'Umum',
  `pertanyaan` varchar(255) NOT NULL,
  `jawaban` text NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parent_cs_faq`
--

LOCK TABLES `parent_cs_faq` WRITE;
/*!40000 ALTER TABLE `parent_cs_faq` DISABLE KEYS */;
INSERT INTO `parent_cs_faq` VALUES
(1,'Izin & Kehadiran','Bagaimana prosedur izin tidak masuk sekolah karena sakit atau keperluan keluarga?','Orang tua dapat mengirimkan pemberitahuan izin melalui menu Chat Sekolah dengan tujuan Wali Kelas sebelum jam masuk pelajaran, disertai keterangan alasan atau surat dokter jika sakit lebih dari 2 hari.',1,'2026-11-30 12:17:46'),
(2,'Ujian & Akademik','Di mana saya bisa melihat jadwal ujian CBT dan nilai anak saya?','Jadwal ujian CBT aktif, riwayat nilai CBT, dan nilai rapor PTS/Akhir dapat dipantau langsung melalui menu Ujian & Nilai pada Portal Orang Tua (NOS Parent).',1,'2026-11-30 12:17:46'),
(3,'Kedisiplinan & BK','Bagaimana sistem poin kedisiplinan dan layanan konseling BK?','Poin pelanggaran, poin prestasi, serta informasi pembinaan atau undangan dari BK/Waka Kesiswaan dapat dilihat di menu Kedisiplinan. Untuk konsultasi khusus, silakan sambungkan percakapan ini ke Guru BK.',1,'2026-11-30 12:17:46'),
(4,'Layanan Tata Usaha','Jam operasional layanan Tata Usaha dan perubahan data siswa/orang tua?','Layanan Tata Usaha dibuka pada hari kerja pukul 07.30 - 14.00 WIB. Untuk pembaruan nomor HP atau data siswa, silakan hubungi Admin / Tata Usaha melalui fitur Chat Sekolah.',1,'2026-11-30 12:17:46');
/*!40000 ALTER TABLE `parent_cs_faq` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parent_messages`
--

DROP TABLE IF EXISTS `parent_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parent_messages` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `thread_id` int(11) unsigned NOT NULL,
  `sender_type` enum('parent','ai_cs','school') NOT NULL DEFAULT 'parent',
  `sender_user_id` int(10) unsigned DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pm_thread` (`thread_id`)
) ENGINE=InnoDB AUTO_INCREMENT=346 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parent_messages`
--

LOCK TABLES `parent_messages` WRITE;
/*!40000 ALTER TABLE `parent_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `parent_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parent_siswa`
--

DROP TABLE IF EXISTS `parent_siswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parent_siswa` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `hubungan` enum('ayah','ibu','wali') NOT NULL DEFAULT 'wali',
  `is_primary` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_parent_siswa` (`user_id`,`id_siswa`),
  KEY `idx_parent_user` (`user_id`),
  KEY `idx_parent_siswa` (`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=382 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parent_siswa`
--

LOCK TABLES `parent_siswa` WRITE;
/*!40000 ALTER TABLE `parent_siswa` DISABLE KEYS */;
/*!40000 ALTER TABLE `parent_siswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `parent_threads`
--

DROP TABLE IF EXISTS `parent_threads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `parent_threads` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `parent_user_id` int(10) unsigned NOT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `tujuan` enum('ai_cs','wali_kelas','bk','kesiswaan','admin') NOT NULL DEFAULT 'ai_cs',
  `kategori` enum('akademik','kedisiplinan','izin','administrasi','umum') NOT NULL DEFAULT 'umum',
  `subjek` varchar(200) NOT NULL,
  `ai_summary` text DEFAULT NULL,
  `status` enum('ai_triage','menunggu_sekolah','dibalas','selesai') NOT NULL DEFAULT 'ai_triage',
  `assigned_user_id` int(10) unsigned DEFAULT NULL,
  `last_message_at` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pt_parent` (`parent_user_id`),
  KEY `idx_pt_status` (`status`),
  KEY `idx_pt_tujuan` (`tujuan`)
) ENGINE=InnoDB AUTO_INCREMENT=180 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `parent_threads`
--

LOCK TABLES `parent_threads` WRITE;
/*!40000 ALTER TABLE `parent_threads` DISABLE KEYS */;
/*!40000 ALTER TABLE `parent_threads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perpustakaan_buku`
--

DROP TABLE IF EXISTS `perpustakaan_buku`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `perpustakaan_buku` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `judul` varchar(255) NOT NULL,
  `pengarang` varchar(150) NOT NULL,
  `penerbit` varchar(150) DEFAULT NULL,
  `tahun_terbit` int(11) DEFAULT NULL,
  `isbn` varchar(50) DEFAULT NULL,
  `barcode_buku` varchar(60) NOT NULL,
  `kategori` varchar(80) DEFAULT 'Umum',
  `lokasi_rak` varchar(80) DEFAULT NULL,
  `format_buku` enum('fisik','digital','hybrid') DEFAULT 'fisik',
  `stok_total` int(11) DEFAULT 1,
  `stok_tersedia` int(11) DEFAULT 1,
  `file_gdrive_url` varchar(500) DEFAULT NULL,
  `cover_gdrive_url` varchar(500) DEFAULT NULL,
  `sinopsis` text DEFAULT NULL,
  `sumber_karya` enum('penerbit_luar','karya_guru_nos') DEFAULT 'penerbit_luar',
  `id_karya_guru` int(11) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_barcode` (`barcode_buku`)
) ENGINE=InnoDB AUTO_INCREMENT=147 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perpustakaan_buku`
--

LOCK TABLES `perpustakaan_buku` WRITE;
/*!40000 ALTER TABLE `perpustakaan_buku` DISABLE KEYS */;
INSERT INTO `perpustakaan_buku` VALUES
(52,'B12D7567A Buku','Penulis',NULL,NULL,NULL,'B12D7567A','Umum',NULL,'fisik',1,0,NULL,NULL,NULL,'penerbit_luar',NULL,1,'2026-11-30 12:18:40','2026-11-30 12:18:40');
/*!40000 ALTER TABLE `perpustakaan_buku` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `perpustakaan_sirkulasi`
--

DROP TABLE IF EXISTS `perpustakaan_sirkulasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `perpustakaan_sirkulasi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_transaksi` varchar(60) NOT NULL,
  `id_buku` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `batas_kembali` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `kondisi_kembali` enum('baik','rusak_ringan','rusak_berat','hilang') DEFAULT NULL,
  `status` enum('dipinjam','kembali','terlambat','hilang') DEFAULT 'dipinjam',
  `denda` decimal(10,2) DEFAULT 0.00,
  `catatan` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sirkulasi_buku` (`id_buku`),
  KEY `idx_sirkulasi_siswa` (`id_siswa`),
  CONSTRAINT `fk_sirkulasi_buku` FOREIGN KEY (`id_buku`) REFERENCES `perpustakaan_buku` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=146 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `perpustakaan_sirkulasi`
--

LOCK TABLES `perpustakaan_sirkulasi` WRITE;
/*!40000 ALTER TABLE `perpustakaan_sirkulasi` DISABLE KEYS */;
/*!40000 ALTER TABLE `perpustakaan_sirkulasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pos_kantin_produk`
--

DROP TABLE IF EXISTS `pos_kantin_produk`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pos_kantin_produk` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `nama_produk` varchar(120) NOT NULL,
  `kategori` enum('makanan','minuman','atk_koperasi') DEFAULT 'makanan',
  `harga` bigint(20) NOT NULL DEFAULT 0,
  `stok` int(11) NOT NULL DEFAULT 50,
  `is_active` tinyint(1) DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pos_kantin_produk`
--

LOCK TABLES `pos_kantin_produk` WRITE;
/*!40000 ALTER TABLE `pos_kantin_produk` DISABLE KEYS */;
INSERT INTO `pos_kantin_produk` VALUES
(1,'Nasi Soto / Menu Sehat','makanan',10000,50,1),
(2,'Roti Gandum / Kudapan','makanan',5000,50,1),
(3,'Air Mineral 600ml','minuman',3000,100,1),
(4,'Susu Kotak UHT','minuman',6000,60,1),
(5,'Buku Tulis Koperasi','atk_koperasi',4500,100,1);
/*!40000 ALTER TABLE `pos_kantin_produk` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pos_kantin_transaksi`
--

DROP TABLE IF EXISTS `pos_kantin_transaksi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `pos_kantin_transaksi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_trx` varchar(40) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `total_belanja` bigint(20) NOT NULL DEFAULT 0,
  `ringkasan_item` varchar(255) NOT NULL,
  `metode` enum('saldo_deposit','tunai') DEFAULT 'saldo_deposit',
  `kasir_user_id` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pos_tgl` (`tanggal`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pos_kantin_transaksi`
--

LOCK TABLES `pos_kantin_transaksi` WRITE;
/*!40000 ALTER TABLE `pos_kantin_transaksi` DISABLE KEYS */;
/*!40000 ALTER TABLE `pos_kantin_transaksi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `post`
--

DROP TABLE IF EXISTS `post`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `post` (
  `id_post` int(11) NOT NULL AUTO_INCREMENT,
  `dari` int(11) DEFAULT NULL,
  `dari_group` int(11) DEFAULT NULL,
  `kepada` text NOT NULL,
  `text` longtext NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `updated` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id_post`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `post`
--

LOCK TABLES `post` WRITE;
/*!40000 ALTER TABLE `post` DISABLE KEYS */;
/*!40000 ALTER TABLE `post` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `post_comments`
--

DROP TABLE IF EXISTS `post_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `post_comments` (
  `id_comment` int(11) NOT NULL AUTO_INCREMENT,
  `id_post` int(11) DEFAULT NULL,
  `dari` int(11) DEFAULT NULL,
  `dari_group` int(11) DEFAULT NULL,
  `text` longtext NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `updated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `type` varchar(1) NOT NULL DEFAULT '1' COMMENT '1:pengumuman, 2:materi, 3:tugas',
  PRIMARY KEY (`id_comment`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `post_comments`
--

LOCK TABLES `post_comments` WRITE;
/*!40000 ALTER TABLE `post_comments` DISABLE KEYS */;
/*!40000 ALTER TABLE `post_comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `post_reply`
--

DROP TABLE IF EXISTS `post_reply`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `post_reply` (
  `id_reply` int(11) NOT NULL AUTO_INCREMENT,
  `id_comment` int(11) DEFAULT NULL,
  `dari` int(11) DEFAULT NULL,
  `dari_group` int(11) DEFAULT NULL,
  `text` longtext NOT NULL,
  `tanggal` datetime NOT NULL DEFAULT current_timestamp(),
  `updated` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `type` varchar(1) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id_reply`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `post_reply`
--

LOCK TABLES `post_reply` WRITE;
/*!40000 ALTER TABLE `post_reply` DISABLE KEYS */;
/*!40000 ALTER TABLE `post_reply` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ppdb_berkas`
--

DROP TABLE IF EXISTS `ppdb_berkas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ppdb_berkas` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `peserta_id` int(11) unsigned NOT NULL,
  `jenis_berkas` enum('kartu_keluarga','akta_kelahiran','ijazah_skhun','rapor','pas_foto','sertifikat_prestasi','kip_pkh','lainnya') NOT NULL,
  `nama_file` varchar(255) NOT NULL,
  `path_file` varchar(255) NOT NULL,
  `ukuran_kb` int(11) NOT NULL DEFAULT 0,
  `status_verifikasi` enum('menunggu','valid','tidak_valid') NOT NULL DEFAULT 'menunggu',
  `catatan` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_peserta` (`peserta_id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ppdb_berkas`
--

LOCK TABLES `ppdb_berkas` WRITE;
/*!40000 ALTER TABLE `ppdb_berkas` DISABLE KEYS */;
INSERT INTO `ppdb_berkas` VALUES
(1,3,'kartu_keluarga','ketua-keluarga.pdf','uploads/ppdb/tenants/demo/ppdb/berkas/202611/f5836e45e0a6df91a655153730edf675dbe7cc93.pdf',1,'menunggu',NULL,'2026-11-30 10:30:10');
/*!40000 ALTER TABLE `ppdb_berkas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ppdb_gelombang`
--

DROP TABLE IF EXISTS `ppdb_gelombang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ppdb_gelombang` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(100) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `tgl_mulai` date NOT NULL,
  `tgl_selesai` date NOT NULL,
  `tgl_pengumuman` date DEFAULT NULL,
  `kuota` int(11) unsigned NOT NULL DEFAULT 100,
  `biaya_daftar` decimal(14,2) NOT NULL DEFAULT 0.00,
  `keterangan` text DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ppdb_gelombang`
--

LOCK TABLES `ppdb_gelombang` WRITE;
/*!40000 ALTER TABLE `ppdb_gelombang` DISABLE KEYS */;
/*!40000 ALTER TABLE `ppdb_gelombang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ppdb_jalur`
--

DROP TABLE IF EXISTS `ppdb_jalur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ppdb_jalur` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(30) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `syarat_khusus` text DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ppdb_jalur`
--

LOCK TABLES `ppdb_jalur` WRITE;
/*!40000 ALTER TABLE `ppdb_jalur` DISABLE KEYS */;
/*!40000 ALTER TABLE `ppdb_jalur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ppdb_peserta`
--

DROP TABLE IF EXISTS `ppdb_peserta`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ppdb_peserta` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `no_peserta` varchar(40) NOT NULL,
  `gelombang_id` int(11) unsigned NOT NULL,
  `jalur_id` int(11) unsigned NOT NULL,
  `nisn` varchar(20) NOT NULL,
  `nik` varchar(30) DEFAULT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `jenis_kelamin` enum('L','P') NOT NULL DEFAULT 'L',
  `tempat_lahir` varchar(100) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `agama` varchar(20) DEFAULT 'Islam',
  `sekolah_asal` varchar(120) DEFAULT NULL,
  `no_hp` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `alamat_lengkap` text DEFAULT NULL,
  `rt` varchar(5) DEFAULT NULL,
  `rw` varchar(5) DEFAULT NULL,
  `kelurahan` varchar(100) DEFAULT NULL,
  `kecamatan` varchar(100) DEFAULT NULL,
  `kabupaten` varchar(100) DEFAULT NULL,
  `provinsi` varchar(100) DEFAULT NULL,
  `nama_ayah` varchar(150) DEFAULT NULL,
  `pekerjaan_ayah` varchar(100) DEFAULT NULL,
  `nohp_ayah` varchar(20) DEFAULT NULL,
  `nama_ibu` varchar(150) DEFAULT NULL,
  `pekerjaan_ibu` varchar(100) DEFAULT NULL,
  `nohp_ibu` varchar(20) DEFAULT NULL,
  `nama_wali` varchar(150) DEFAULT NULL,
  `nohp_wali` varchar(20) DEFAULT NULL,
  `biaya_daftar` decimal(14,2) NOT NULL DEFAULT 0.00,
  `status_bayar` enum('belum_bayar','menunggu_verifikasi','lunas','gratis') NOT NULL DEFAULT 'belum_bayar',
  `bukti_bayar` varchar(255) DEFAULT NULL,
  `metode_bayar_id` int(11) unsigned DEFAULT NULL,
  `tgl_bayar` datetime DEFAULT NULL,
  `status_berkas` enum('belum_lengkap','menunggu_verifikasi','lengkap','perlu_revisi') NOT NULL DEFAULT 'belum_lengkap',
  `catatan_berkas` text DEFAULT NULL,
  `nilai_tes` decimal(6,2) DEFAULT NULL,
  `catatan_seleksi` text DEFAULT NULL,
  `status_kelulusan` enum('proses','lulus','cadangan','tidak_lulus') NOT NULL DEFAULT 'proses',
  `status_daftar_ulang` enum('belum','menunggu_verifikasi','selesai') NOT NULL DEFAULT 'belum',
  `id_siswa_migrasi` int(11) DEFAULT NULL,
  `id_kelas_diterima` int(11) DEFAULT NULL,
  `migrated_at` datetime DEFAULT NULL,
  `auth_pin` varchar(255) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `no_peserta` (`no_peserta`),
  KEY `idx_gelombang` (`gelombang_id`),
  KEY `idx_jalur` (`jalur_id`),
  KEY `idx_nisn` (`nisn`),
  KEY `idx_status_kelulusan` (`status_kelulusan`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ppdb_peserta`
--

LOCK TABLES `ppdb_peserta` WRITE;
/*!40000 ALTER TABLE `ppdb_peserta` DISABLE KEYS */;
/*!40000 ALTER TABLE `ppdb_peserta` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presensi_config`
--

DROP TABLE IF EXISTS `presensi_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presensi_config` (
  `hari_ke` tinyint(3) unsigned NOT NULL,
  `nama_hari` varchar(16) NOT NULL,
  `is_aktif` tinyint(1) NOT NULL DEFAULT 1,
  `jam_mulai_masuk` time NOT NULL DEFAULT '06:00:00',
  `batas_tepat_waktu` time NOT NULL DEFAULT '07:00:00',
  `batas_cutoff_pagi` time NOT NULL DEFAULT '08:30:00',
  `jam_mulai_pulang` time NOT NULL DEFAULT '14:00:00',
  `jam_batas_pulang` time NOT NULL DEFAULT '16:30:00',
  `wajib_scan_pulang` tinyint(1) NOT NULL DEFAULT 1,
  `cooldown_menit` int(11) NOT NULL DEFAULT 30,
  `ambang_kelas_kosong_menit` int(11) NOT NULL DEFAULT 15,
  `double_lock_pengurus` tinyint(1) NOT NULL DEFAULT 1,
  `auto_poin_terlambat` tinyint(1) NOT NULL DEFAULT 1,
  `auto_poin_bolos` tinyint(1) NOT NULL DEFAULT 1,
  `notif_ortu_masuk` tinyint(1) NOT NULL DEFAULT 1,
  `notif_ortu_pulang` tinyint(1) NOT NULL DEFAULT 1,
  `notif_ortu_izin_pulang` tinyint(1) NOT NULL DEFAULT 1,
  `notif_ortu_bolos` tinyint(1) NOT NULL DEFAULT 1,
  `notif_guru_kelas_kosong` tinyint(1) NOT NULL DEFAULT 1,
  `mode_tujuan_ortu` enum('prioritas_satu','semua_aktif') NOT NULL DEFAULT 'prioritas_satu',
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`hari_ke`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presensi_config`
--

LOCK TABLES `presensi_config` WRITE;
/*!40000 ALTER TABLE `presensi_config` DISABLE KEYS */;
INSERT INTO `presensi_config` VALUES
(1,'Senin',1,'06:00:00','07:00:00','08:30:00','14:00:00','16:30:00',1,30,15,1,1,1,1,1,1,1,1,'prioritas_satu','2026-11-26 11:25:01'),
(2,'Selasa',1,'06:00:00','07:00:00','08:30:00','14:00:00','16:30:00',1,30,15,1,1,1,1,1,1,1,1,'prioritas_satu','2026-11-26 11:25:01'),
(3,'Rabu',1,'06:00:00','07:00:00','08:30:00','14:00:00','16:30:00',1,30,15,1,1,1,1,1,1,1,1,'prioritas_satu','2026-11-26 11:25:01'),
(4,'Kamis',1,'06:00:00','07:00:00','08:30:00','14:00:00','16:30:00',1,30,15,1,1,1,1,1,1,1,1,'prioritas_satu','2026-11-26 11:25:01'),
(5,'Jumat',1,'06:00:00','07:00:00','08:30:00','11:15:00','16:30:00',1,30,15,1,1,1,1,1,1,1,1,'prioritas_satu','2026-11-26 11:25:01'),
(6,'Sabtu',0,'06:00:00','07:00:00','08:30:00','14:00:00','16:30:00',1,30,15,1,1,1,1,1,1,1,1,'prioritas_satu','2026-11-26 11:25:01'),
(7,'Minggu',0,'06:00:00','07:00:00','08:30:00','14:00:00','16:30:00',1,30,15,1,1,1,1,1,1,1,1,'prioritas_satu','2026-11-26 11:25:01');
/*!40000 ALTER TABLE `presensi_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presensi_gerbang`
--

DROP TABLE IF EXISTS `presensi_gerbang`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presensi_gerbang` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) DEFAULT NULL,
  `id_smt` int(11) DEFAULT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `jenis` enum('masuk','izin_pulang','pulang','alfa_cutoff') NOT NULL DEFAULT 'masuk',
  `waktu` datetime NOT NULL,
  `status` enum('tepat_waktu','terlambat','izin_sakit','izin_keluarga','dispensasi','pulang_resmi','manual','tanpa_keterangan') NOT NULL DEFAULT 'tepat_waktu',
  `menit_telat` int(11) NOT NULL DEFAULT 0,
  `metode` enum('qr_scan','barcode_scan','manual_piket','izin_ortu') NOT NULL DEFAULT 'qr_scan',
  `alasan` varchar(255) DEFAULT NULL,
  `penjemput` varchar(120) DEFAULT NULL,
  `petugas_user_id` int(10) unsigned DEFAULT NULL,
  `device` varchar(120) DEFAULT NULL,
  `disiplin_catatan_id` int(10) unsigned DEFAULT NULL,
  `wa_queued` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tgl_siswa_jenis` (`tanggal`,`id_siswa`,`jenis`),
  KEY `idx_siswa` (`id_siswa`),
  KEY `idx_kelas_tgl` (`id_kelas`,`tanggal`)
) ENGINE=InnoDB AUTO_INCREMENT=1096 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presensi_gerbang`
--

LOCK TABLES `presensi_gerbang` WRITE;
/*!40000 ALTER TABLE `presensi_gerbang` DISABLE KEYS */;
INSERT INTO `presensi_gerbang` VALUES
(1078,7,2,102109,1458,'2026-12-02','pulang','2026-12-02 12:37:09','terlambat',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1079,7,2,102110,1459,'2026-12-02','masuk','2026-12-02 12:36:39','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1080,7,2,102111,1460,'2026-12-02','masuk','2026-12-02 12:36:09','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1081,7,2,102112,1461,'2026-12-02','masuk','2026-12-02 12:35:39','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1082,7,2,102113,1458,'2026-12-02','masuk','2026-12-02 12:35:09','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1083,7,2,102114,1459,'2026-12-02','masuk','2026-12-02 12:34:39','terlambat',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1084,7,2,102115,1460,'2026-12-02','masuk','2026-12-02 12:34:09','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1085,7,2,102116,1461,'2026-12-02','pulang','2026-12-02 12:33:39','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1086,7,2,102117,1458,'2026-12-02','masuk','2026-12-02 12:33:09','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1087,7,2,102118,1459,'2026-12-02','masuk','2026-12-02 12:32:39','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1088,7,2,102119,1460,'2026-12-02','masuk','2026-12-02 12:32:09','terlambat',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1089,7,2,102120,1461,'2026-12-02','masuk','2026-12-02 12:31:39','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1090,7,2,102121,1458,'2026-12-02','masuk','2026-12-02 12:31:09','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1091,7,2,102122,1459,'2026-12-02','masuk','2026-12-02 12:30:39','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1092,7,2,102123,1460,'2026-12-02','pulang','2026-12-02 12:30:09','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1093,7,2,102124,1461,'2026-12-02','masuk','2026-12-02 12:29:39','terlambat',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1094,7,2,102125,1458,'2026-12-02','masuk','2026-12-02 12:29:09','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09'),
(1095,7,2,102126,1459,'2026-12-02','masuk','2026-12-02 12:28:39','tepat_waktu',0,'qr_scan',NULL,NULL,NULL,NULL,NULL,0,'2026-12-02 12:37:09');
/*!40000 ALTER TABLE `presensi_gerbang` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presensi_izin_ortu`
--

DROP TABLE IF EXISTS `presensi_izin_ortu`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presensi_izin_ortu` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) DEFAULT NULL,
  `id_smt` int(11) DEFAULT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `jenis_izin` enum('sakit','izin_keluarga','dispensasi') NOT NULL DEFAULT 'sakit',
  `keterangan` text DEFAULT NULL,
  `lampiran_foto` varchar(255) DEFAULT NULL,
  `diajukan_oleh_user_id` int(10) unsigned DEFAULT NULL,
  `status_persetujuan` enum('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  `disetujui_oleh_user_id` int(10) unsigned DEFAULT NULL,
  `disetujui_at` datetime DEFAULT NULL,
  `catatan_petugas` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_izin_range` (`tanggal_mulai`,`tanggal_selesai`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presensi_izin_ortu`
--

LOCK TABLES `presensi_izin_ortu` WRITE;
/*!40000 ALTER TABLE `presensi_izin_ortu` DISABLE KEYS */;
/*!40000 ALTER TABLE `presensi_izin_ortu` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presensi_kbm_jurnal`
--

DROP TABLE IF EXISTS `presensi_kbm_jurnal`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presensi_kbm_jurnal` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) DEFAULT NULL,
  `id_smt` int(11) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `id_hari` tinyint(3) unsigned DEFAULT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `id_guru` int(11) NOT NULL,
  `jam_ke` tinyint(3) unsigned NOT NULL,
  `jam_selesai_ke` tinyint(3) unsigned DEFAULT NULL,
  `jadwal_mulai` time DEFAULT NULL,
  `waktu_checkin` datetime DEFAULT NULL,
  `menit_telat_guru` int(11) NOT NULL DEFAULT 0,
  `metode_validasi` enum('double_lock','qr_kelas','piket_tugas') NOT NULL DEFAULT 'double_lock',
  `verifier_siswa_id` int(11) DEFAULT NULL,
  `verifier_jabatan` varchar(40) DEFAULT NULL,
  `topik` varchar(255) DEFAULT NULL,
  `catatan_kbm` text DEFAULT NULL,
  `status` enum('hadir','terlambat','kosong','izin','tugas') NOT NULL DEFAULT 'hadir',
  `wa_reminder_sent` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tgl_kelas_jam` (`tanggal`,`id_kelas`,`jam_ke`),
  KEY `idx_guru_tgl` (`id_guru`,`tanggal`)
) ENGINE=InnoDB AUTO_INCREMENT=249 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presensi_kbm_jurnal`
--

LOCK TABLES `presensi_kbm_jurnal` WRITE;
/*!40000 ALTER TABLE `presensi_kbm_jurnal` DISABLE KEYS */;
INSERT INTO `presensi_kbm_jurnal` VALUES
(245,7,2,'2026-12-02',NULL,1458,811,2168,1,NULL,NULL,NULL,0,'double_lock',NULL,NULL,'Pembelajaran Tematik Sekolah Impian',NULL,'hadir',0,NULL,'2026-12-02 12:37:09'),
(246,7,2,'2026-12-02',NULL,1459,812,2169,2,NULL,NULL,NULL,0,'double_lock',NULL,NULL,'Pembelajaran Tematik Sekolah Impian',NULL,'hadir',0,NULL,'2026-12-02 12:37:09'),
(247,7,2,'2026-12-02',NULL,1460,813,2170,3,NULL,NULL,NULL,0,'double_lock',NULL,NULL,'Pembelajaran Tematik Sekolah Impian',NULL,'hadir',0,NULL,'2026-12-02 12:37:09'),
(248,7,2,'2026-12-02',NULL,1461,811,2168,4,NULL,NULL,NULL,0,'double_lock',NULL,NULL,'Pembelajaran Tematik Sekolah Impian',NULL,'hadir',0,NULL,'2026-12-02 12:37:09');
/*!40000 ALTER TABLE `presensi_kbm_jurnal` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presensi_kbm_siswa`
--

DROP TABLE IF EXISTS `presensi_kbm_siswa`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presensi_kbm_siswa` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_jurnal` int(10) unsigned NOT NULL,
  `tanggal` date NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `status` enum('hadir','sakit','izin','alfa','bolos','dispen') NOT NULL DEFAULT 'hadir',
  `verifikasi_piket` enum('tidak_perlu','menunggu_piket','terkonfirmasi_kabur','bukan_kabur') NOT NULL DEFAULT 'tidak_perlu',
  `verified_by` int(10) unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `disiplin_catatan_id` int(10) unsigned DEFAULT NULL,
  `catatan` varchar(255) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_jurnal_siswa` (`id_jurnal`,`id_siswa`),
  KEY `idx_tgl_verif` (`tanggal`,`verifikasi_piket`)
) ENGINE=InnoDB AUTO_INCREMENT=1051 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presensi_kbm_siswa`
--

LOCK TABLES `presensi_kbm_siswa` WRITE;
/*!40000 ALTER TABLE `presensi_kbm_siswa` DISABLE KEYS */;
INSERT INTO `presensi_kbm_siswa` VALUES
(1033,245,'2026-12-02',102109,1458,'bolos','menunggu_piket',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1034,245,'2026-12-02',102113,1458,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1035,245,'2026-12-02',102117,1458,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1036,245,'2026-12-02',102121,1458,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1037,245,'2026-12-02',102125,1458,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1038,246,'2026-12-02',102110,1459,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1039,246,'2026-12-02',102114,1459,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1040,246,'2026-12-02',102118,1459,'izin','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1041,246,'2026-12-02',102122,1459,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1042,246,'2026-12-02',102126,1459,'bolos','menunggu_piket',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1043,247,'2026-12-02',102111,1460,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1044,247,'2026-12-02',102115,1460,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1045,247,'2026-12-02',102119,1460,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1046,247,'2026-12-02',102123,1460,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1047,248,'2026-12-02',102112,1461,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1048,248,'2026-12-02',102116,1461,'izin','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1049,248,'2026-12-02',102120,1461,'hadir','tidak_perlu',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09'),
(1050,248,'2026-12-02',102124,1461,'bolos','menunggu_piket',NULL,NULL,NULL,NULL,'2026-12-02 12:37:09');
/*!40000 ALTER TABLE `presensi_kbm_siswa` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `presensi_token_kelas`
--

DROP TABLE IF EXISTS `presensi_token_kelas`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `presensi_token_kelas` (
  `id_kelas` int(11) NOT NULL,
  `token` varchar(32) NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `regenerated_at` datetime NOT NULL DEFAULT current_timestamp(),
  `regenerated_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_kelas`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `presensi_token_kelas`
--

LOCK TABLES `presensi_token_kelas` WRITE;
/*!40000 ALTER TABLE `presensi_token_kelas` DISABLE KEYS */;
INSERT INTO `presensi_token_kelas` VALUES
(337,'2RQH9WMCLU',1,'2026-11-30 12:24:04',NULL),
(338,'P2BVQHDFFG',1,'2026-11-30 12:24:04',NULL),
(339,'LGGK4V9VZZ',1,'2026-11-30 12:24:04',NULL),
(1192,'MBCFLKTDY3',1,'2026-12-01 02:33:24',NULL),
(1225,'UZ8WLY3ZTL',1,'2026-12-01 02:36:55',NULL),
(1258,'C4VM2FGJ9M',1,'2026-12-01 02:39:40',NULL),
(1282,'7FXFVGN9AT',1,'2026-12-01 10:09:12',NULL),
(1373,'Q5ZCMTMEKZ',1,'2026-12-01 20:27:52',NULL),
(1410,'F2FM6HH65R',1,'2026-12-01 20:34:16',NULL);
/*!40000 ALTER TABLE `presensi_token_kelas` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `public_rate_limit`
--

DROP TABLE IF EXISTS `public_rate_limit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `public_rate_limit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rate_key` char(64) NOT NULL,
  `scope` varchar(60) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rate_key_created` (`rate_key`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=569 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `public_rate_limit`
--

LOCK TABLES `public_rate_limit` WRITE;
/*!40000 ALTER TABLE `public_rate_limit` DISABLE KEYS */;
/*!40000 ALTER TABLE `public_rate_limit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_admin_setting`
--

DROP TABLE IF EXISTS `rapor_admin_setting`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_admin_setting` (
  `id_setting` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL DEFAULT 0,
  `id_smt` int(11) NOT NULL DEFAULT 0,
  `kkm_tunggal` int(11) NOT NULL DEFAULT 0,
  `kkm` int(11) DEFAULT NULL,
  `bobot_ph` int(11) DEFAULT NULL,
  `bobot_pts` int(11) DEFAULT NULL,
  `bobot_pas` int(11) DEFAULT NULL,
  `bobot_absen` int(11) DEFAULT NULL,
  `tgl_rapor_akhir` varchar(100) DEFAULT NULL,
  `tgl_rapor_kelas_akhir` varchar(100) DEFAULT NULL,
  `tgl_rapor_pts` varchar(100) DEFAULT NULL,
  `nip_kepsek` int(11) DEFAULT 0,
  `nip_walikelas` int(11) DEFAULT 0,
  `bobot_km_sumatif` int(11) NOT NULL DEFAULT 60,
  `bobot_km_sas` int(11) NOT NULL DEFAULT 40,
  `nilai_dikunci` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_setting`) USING BTREE,
  UNIQUE KEY `uniq_rapor_setting_periode` (`id_tp`,`id_smt`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_admin_setting`
--

LOCK TABLES `rapor_admin_setting` WRITE;
/*!40000 ALTER TABLE `rapor_admin_setting` DISABLE KEYS */;
INSERT INTO `rapor_admin_setting` VALUES
(1,7,1,1,75,40,20,40,0,'','','',0,0,60,40,0),
(30,0,1,1,75,40,20,40,0,'','','',0,0,60,40,0);
/*!40000 ALTER TABLE `rapor_admin_setting` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_catatan_wali`
--

DROP TABLE IF EXISTS `rapor_catatan_wali`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_catatan_wali` (
  `id_catatan_wali` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL DEFAULT 0,
  `id_smt` int(11) NOT NULL DEFAULT 0,
  `id_kelas` int(11) DEFAULT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `nilai` longtext DEFAULT NULL,
  `deskripsi` longtext DEFAULT NULL,
  PRIMARY KEY (`id_catatan_wali`) USING BTREE,
  UNIQUE KEY `uniq_rcw_siswa` (`id_tp`,`id_smt`,`id_siswa`),
  KEY `idx_rcw_ctx` (`id_tp`,`id_smt`,`id_kelas`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_catatan_wali`
--

LOCK TABLES `rapor_catatan_wali` WRITE;
/*!40000 ALTER TABLE `rapor_catatan_wali` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_catatan_wali` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_data_catatan`
--

DROP TABLE IF EXISTS `rapor_data_catatan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_data_catatan` (
  `id_catatan` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL DEFAULT 0,
  `id_smt` int(11) NOT NULL DEFAULT 0,
  `id_kelas` int(11) DEFAULT NULL,
  `jenis` int(11) NOT NULL COMMENT '1=desk absensi, 2=desk catatan, 3=desk ranking',
  `kode` int(11) NOT NULL,
  `deskripsi` varchar(150) NOT NULL,
  `rank` varchar(7) DEFAULT NULL,
  PRIMARY KEY (`id_catatan`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_data_catatan`
--

LOCK TABLES `rapor_data_catatan` WRITE;
/*!40000 ALTER TABLE `rapor_data_catatan` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_data_catatan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_data_fisik`
--

DROP TABLE IF EXISTS `rapor_data_fisik`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_data_fisik` (
  `id_fisik` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL DEFAULT 0,
  `id_smt` int(11) NOT NULL DEFAULT 0,
  `id_kelas` int(11) DEFAULT NULL,
  `jenis` int(11) NOT NULL COMMENT '1=pendengaran, 2=penglihatan, 3=gigi, 4=lain-lain',
  `kode` int(11) NOT NULL,
  `deskripsi` longtext NOT NULL,
  PRIMARY KEY (`id_fisik`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_data_fisik`
--

LOCK TABLES `rapor_data_fisik` WRITE;
/*!40000 ALTER TABLE `rapor_data_fisik` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_data_fisik` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_data_sikap`
--

DROP TABLE IF EXISTS `rapor_data_sikap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_data_sikap` (
  `id_sikap` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL DEFAULT 0,
  `id_smt` int(11) NOT NULL DEFAULT 0,
  `id_kelas` int(11) DEFAULT NULL,
  `jenis` int(11) NOT NULL COMMENT '1=spiritual, 2=sosial',
  `kode` int(11) NOT NULL,
  `sikap` varchar(100) NOT NULL,
  PRIMARY KEY (`id_sikap`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_data_sikap`
--

LOCK TABLES `rapor_data_sikap` WRITE;
/*!40000 ALTER TABLE `rapor_data_sikap` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_data_sikap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_fisik`
--

DROP TABLE IF EXISTS `rapor_fisik`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_fisik` (
  `id_fisik` int(11) NOT NULL AUTO_INCREMENT,
  `id_kelas` int(11) DEFAULT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `kondisi` longtext NOT NULL,
  `tinggi` int(11) NOT NULL,
  `berat` int(11) NOT NULL,
  PRIMARY KEY (`id_fisik`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_fisik`
--

LOCK TABLES `rapor_fisik` WRITE;
/*!40000 ALTER TABLE `rapor_fisik` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_fisik` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_input_audit`
--

DROP TABLE IF EXISTS `rapor_input_audit`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_input_audit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `entity` varchar(40) NOT NULL,
  `entity_id` varchar(50) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `aksi` varchar(20) NOT NULL,
  `detail_json` text DEFAULT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rapor_audit_ctx` (`id_tp`,`id_smt`,`entity`,`id_kelas`)
) ENGINE=InnoDB AUTO_INCREMENT=348 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_input_audit`
--

LOCK TABLES `rapor_input_audit` WRITE;
/*!40000 ALTER TABLE `rapor_input_audit` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_input_audit` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_kehadiran`
--

DROP TABLE IF EXISTS `rapor_kehadiran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_kehadiran` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `sakit` int(11) NOT NULL DEFAULT 0,
  `izin` int(11) NOT NULL DEFAULT 0,
  `alpa` int(11) NOT NULL DEFAULT 0,
  `catatan` text DEFAULT NULL,
  `sumber` varchar(20) NOT NULL DEFAULT 'manual',
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rapor_kehadiran` (`id_tp`,`id_smt`,`id_siswa`),
  KEY `idx_rapor_kehadiran_kelas` (`id_tp`,`id_smt`,`id_kelas`)
) ENGINE=InnoDB AUTO_INCREMENT=71 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_kehadiran`
--

LOCK TABLES `rapor_kehadiran` WRITE;
/*!40000 ALTER TABLE `rapor_kehadiran` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_kehadiran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_kikd`
--

DROP TABLE IF EXISTS `rapor_kikd`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_kikd` (
  `id_kikd` int(11) NOT NULL AUTO_INCREMENT,
  `id_mapel_kelas` int(11) DEFAULT NULL,
  `aspek` int(11) NOT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `materi_kikd` longtext NOT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_kikd`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_kikd`
--

LOCK TABLES `rapor_kikd` WRITE;
/*!40000 ALTER TABLE `rapor_kikd` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_kikd` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_kkm`
--

DROP TABLE IF EXISTS `rapor_kkm`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_kkm` (
  `id_kkm` int(11) NOT NULL AUTO_INCREMENT,
  `kkm` int(11) DEFAULT 0,
  `bobot_ph` int(11) DEFAULT 0,
  `bobot_pts` int(11) DEFAULT 0,
  `bobot_pas` int(11) DEFAULT 0,
  `bobot_absen` int(11) DEFAULT 0,
  `beban_jam` int(11) DEFAULT 0,
  `id_tp` int(11) NOT NULL DEFAULT 0,
  `id_smt` int(11) NOT NULL DEFAULT 0,
  `jenis` int(11) NOT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_kkm`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_kkm`
--

LOCK TABLES `rapor_kkm` WRITE;
/*!40000 ALTER TABLE `rapor_kkm` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_kkm` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_naik`
--

DROP TABLE IF EXISTS `rapor_naik`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_naik` (
  `id_naik` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `naik` int(11) NOT NULL,
  PRIMARY KEY (`id_naik`) USING BTREE,
  UNIQUE KEY `uniq_naik_siswa` (`id_tp`,`id_smt`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_naik`
--

LOCK TABLES `rapor_naik` WRITE;
/*!40000 ALTER TABLE `rapor_naik` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_naik` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_narasi_lampiran`
--

LOCK TABLES `rapor_narasi_lampiran` WRITE;
/*!40000 ALTER TABLE `rapor_narasi_lampiran` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_narasi_lampiran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_nilai_akhir`
--

DROP TABLE IF EXISTS `rapor_nilai_akhir`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_nilai_akhir` (
  `id_nilai_akhir` int(11) NOT NULL AUTO_INCREMENT,
  `id_mapel` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `nilai` int(11) DEFAULT 0,
  `akhir` int(11) DEFAULT NULL,
  `predikat` varchar(1) DEFAULT NULL,
  PRIMARY KEY (`id_nilai_akhir`) USING BTREE,
  UNIQUE KEY `uniq_rna_siswa_mapel` (`id_tp`,`id_smt`,`id_mapel`,`id_siswa`),
  KEY `idx_rna_ctx` (`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_nilai_akhir`
--

LOCK TABLES `rapor_nilai_akhir` WRITE;
/*!40000 ALTER TABLE `rapor_nilai_akhir` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_nilai_akhir` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_nilai_ekstra`
--

DROP TABLE IF EXISTS `rapor_nilai_ekstra`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_nilai_ekstra` (
  `id_nilai_ekstra` int(11) NOT NULL AUTO_INCREMENT,
  `id_ekstra` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `nilai` int(11) NOT NULL,
  `predikat` varchar(1) DEFAULT NULL,
  `deskripsi` mediumtext DEFAULT NULL,
  PRIMARY KEY (`id_nilai_ekstra`) USING BTREE,
  UNIQUE KEY `uniq_rne_siswa_ekstra` (`id_tp`,`id_smt`,`id_siswa`,`id_ekstra`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_nilai_ekstra`
--

LOCK TABLES `rapor_nilai_ekstra` WRITE;
/*!40000 ALTER TABLE `rapor_nilai_ekstra` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_nilai_ekstra` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_nilai_harian`
--

DROP TABLE IF EXISTS `rapor_nilai_harian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_nilai_harian` (
  `id_nilai_harian` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) DEFAULT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `p1` varchar(3) DEFAULT NULL,
  `p2` varchar(3) DEFAULT NULL,
  `p3` varchar(3) DEFAULT NULL,
  `p4` varchar(3) DEFAULT NULL,
  `p5` varchar(3) DEFAULT NULL,
  `p6` varchar(3) DEFAULT NULL,
  `p7` varchar(3) DEFAULT NULL,
  `p8` varchar(3) DEFAULT NULL,
  `p_rata_rata` varchar(4) DEFAULT NULL,
  `p_predikat` varchar(1) DEFAULT NULL,
  `p_deskripsi` longtext DEFAULT NULL,
  `k1` varchar(3) DEFAULT NULL,
  `k2` varchar(3) DEFAULT NULL,
  `k3` varchar(3) DEFAULT NULL,
  `k4` varchar(3) DEFAULT NULL,
  `k5` varchar(3) DEFAULT NULL,
  `k6` varchar(3) DEFAULT NULL,
  `k7` varchar(3) DEFAULT NULL,
  `k8` varchar(3) DEFAULT NULL,
  `k_rata_rata` varchar(4) DEFAULT NULL,
  `k_predikat` varchar(1) DEFAULT NULL,
  `k_deskripsi` longtext DEFAULT NULL,
  `jml` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id_nilai_harian`) USING BTREE,
  UNIQUE KEY `uniq_rnh_siswa_mapel` (`id_tp`,`id_smt`,`id_mapel`,`id_siswa`),
  KEY `idx_rnh_ctx` (`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_nilai_harian`
--

LOCK TABLES `rapor_nilai_harian` WRITE;
/*!40000 ALTER TABLE `rapor_nilai_harian` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_nilai_harian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_nilai_pts`
--

DROP TABLE IF EXISTS `rapor_nilai_pts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_nilai_pts` (
  `id_nilai_pts` int(11) NOT NULL AUTO_INCREMENT,
  `id_mapel` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `nilai` int(11) DEFAULT 0,
  `predikat` varchar(1) DEFAULT NULL,
  PRIMARY KEY (`id_nilai_pts`) USING BTREE,
  UNIQUE KEY `uniq_rnp_siswa_mapel` (`id_tp`,`id_smt`,`id_mapel`,`id_siswa`),
  KEY `idx_rnp_ctx` (`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_nilai_pts`
--

LOCK TABLES `rapor_nilai_pts` WRITE;
/*!40000 ALTER TABLE `rapor_nilai_pts` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_nilai_pts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_nilai_sikap`
--

DROP TABLE IF EXISTS `rapor_nilai_sikap`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_nilai_sikap` (
  `id_nilai_sikap` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `id_tp` int(11) NOT NULL DEFAULT 0,
  `id_smt` int(11) NOT NULL DEFAULT 0,
  `jenis` int(11) DEFAULT NULL,
  `nilai` longtext NOT NULL,
  `deskripsi` longtext DEFAULT NULL,
  PRIMARY KEY (`id_nilai_sikap`) USING BTREE,
  UNIQUE KEY `uniq_rns_siswa_jenis` (`id_tp`,`id_smt`,`id_siswa`,`jenis`),
  KEY `idx_rns_ctx` (`id_tp`,`id_smt`,`id_kelas`,`id_siswa`,`jenis`)
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_nilai_sikap`
--

LOCK TABLES `rapor_nilai_sikap` WRITE;
/*!40000 ALTER TABLE `rapor_nilai_sikap` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_nilai_sikap` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapor_prestasi`
--

DROP TABLE IF EXISTS `rapor_prestasi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rapor_prestasi` (
  `id_ranking` int(11) NOT NULL AUTO_INCREMENT,
  `id_kelas` int(11) DEFAULT NULL,
  `id_siswa` int(11) DEFAULT NULL,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `ranking` int(11) NOT NULL,
  `deskripsi` varchar(100) NOT NULL,
  `p1` varchar(100) NOT NULL,
  `p1_desk` varchar(100) NOT NULL,
  `p2` varchar(100) NOT NULL,
  `p2_desk` varchar(100) NOT NULL,
  `p3` varchar(100) NOT NULL,
  `p3_desk` varchar(100) NOT NULL,
  PRIMARY KEY (`id_ranking`) USING BTREE,
  UNIQUE KEY `uniq_rp_siswa` (`id_tp`,`id_smt`,`id_siswa`),
  KEY `idx_rp_ctx` (`id_tp`,`id_smt`,`id_kelas`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapor_prestasi`
--

LOCK TABLES `rapor_prestasi` WRITE;
/*!40000 ALTER TABLE `rapor_prestasi` DISABLE KEYS */;
/*!40000 ALTER TABLE `rapor_prestasi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rm_nilai_akhir`
--

DROP TABLE IF EXISTS `rm_nilai_akhir`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rm_nilai_akhir` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_mapel` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `nilai_sumatif_lingkup` decimal(5,2) DEFAULT NULL,
  `nilai_sas` decimal(5,2) DEFAULT NULL,
  `nilai_akhir` decimal(5,2) DEFAULT NULL,
  `deskripsi_tertinggi` text DEFAULT NULL,
  `deskripsi_bimbingan` text DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rm_nilai_akhir` (`id_tp`,`id_smt`,`id_mapel`,`id_siswa`),
  KEY `idx_rm_akhir_kelas` (`id_tp`,`id_smt`,`id_kelas`),
  KEY `idx_rm_nilai_akhir_mapel` (`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rm_nilai_akhir`
--

LOCK TABLES `rm_nilai_akhir` WRITE;
/*!40000 ALTER TABLE `rm_nilai_akhir` DISABLE KEYS */;
/*!40000 ALTER TABLE `rm_nilai_akhir` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rm_nilai_tp`
--

DROP TABLE IF EXISTS `rm_nilai_tp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rm_nilai_tp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_mapel` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `id_rm_tp` int(11) NOT NULL,
  `nilai_formatif` decimal(5,2) DEFAULT NULL,
  `nilai_sumatif` decimal(5,2) DEFAULT NULL,
  `status_kktp` enum('tercapai','perlu_bimbingan') DEFAULT 'tercapai',
  `catatan` varchar(255) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rm_nilai_tp` (`id_tp`,`id_smt`,`id_siswa`,`id_rm_tp`),
  KEY `idx_rm_nilai_kelas` (`id_tp`,`id_smt`,`id_kelas`,`id_mapel`),
  KEY `idx_rm_nilai_tp_mapel` (`id_tp`,`id_smt`,`id_kelas`,`id_mapel`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=70 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rm_nilai_tp`
--

LOCK TABLES `rm_nilai_tp` WRITE;
/*!40000 ALTER TABLE `rm_nilai_tp` DISABLE KEYS */;
/*!40000 ALTER TABLE `rm_nilai_tp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rm_p5_nilai`
--

DROP TABLE IF EXISTS `rm_p5_nilai`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rm_p5_nilai` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_projek` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `dimensi` varchar(150) NOT NULL,
  `elemen` varchar(150) DEFAULT NULL,
  `sub_elemen` varchar(200) DEFAULT NULL,
  `capaian` enum('BB','MB','BSH','SB') NOT NULL DEFAULT 'BSH',
  `catatan_proses` text DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rm_p5_nilai` (`id_projek`,`id_siswa`,`dimensi`),
  KEY `idx_rm_p5_kelas` (`id_projek`,`id_kelas`),
  KEY `idx_rm_p5_nilai_siswa` (`id_projek`,`id_kelas`,`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=77 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rm_p5_nilai`
--

LOCK TABLES `rm_p5_nilai` WRITE;
/*!40000 ALTER TABLE `rm_p5_nilai` DISABLE KEYS */;
/*!40000 ALTER TABLE `rm_p5_nilai` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rm_p5_projek`
--

DROP TABLE IF EXISTS `rm_p5_projek`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rm_p5_projek` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `fase` varchar(5) NOT NULL DEFAULT 'D',
  `tingkat` varchar(10) NOT NULL DEFAULT '7',
  `tema` varchar(120) NOT NULL,
  `judul_projek` varchar(255) NOT NULL,
  `deskripsi_projek` text DEFAULT NULL,
  `dimensi_json` text DEFAULT NULL,
  `koordinator_guru_id` int(11) DEFAULT NULL,
  `status` enum('perencanaan','berjalan','selesai') DEFAULT 'berjalan',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rm_p5_ctx` (`id_tp`,`id_smt`)
) ENGINE=InnoDB AUTO_INCREMENT=79 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rm_p5_projek`
--

LOCK TABLES `rm_p5_projek` WRITE;
/*!40000 ALTER TABLE `rm_p5_projek` DISABLE KEYS */;
/*!40000 ALTER TABLE `rm_p5_projek` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rm_tp`
--

DROP TABLE IF EXISTS `rm_tp`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rm_tp` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_mapel` int(11) NOT NULL,
  `tingkat` varchar(10) NOT NULL DEFAULT '7',
  `fase` varchar(5) NOT NULL DEFAULT 'D',
  `kode_tp` varchar(30) NOT NULL,
  `deskripsi_tp` text NOT NULL,
  `kktp_nilai` int(11) NOT NULL DEFAULT 75,
  `kktp_deskripsi` varchar(255) DEFAULT NULL,
  `urutan` int(11) NOT NULL DEFAULT 1,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_rm_tp_kode` (`id_tp`,`id_smt`,`id_mapel`,`tingkat`,`kode_tp`),
  KEY `idx_rm_tp_ctx` (`id_tp`,`id_smt`,`id_mapel`,`tingkat`)
) ENGINE=InnoDB AUTO_INCREMENT=112 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rm_tp`
--

LOCK TABLES `rm_tp` WRITE;
/*!40000 ALTER TABLE `rm_tp` DISABLE KEYS */;
/*!40000 ALTER TABLE `rm_tp` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `running_text`
--

DROP TABLE IF EXISTS `running_text`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `running_text` (
  `id_text` int(11) NOT NULL AUTO_INCREMENT,
  `text` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id_text`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `running_text`
--

LOCK TABLES `running_text` WRITE;
/*!40000 ALTER TABLE `running_text` DISABLE KEYS */;
/*!40000 ALTER TABLE `running_text` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saasowner_batch17_marker`
--

DROP TABLE IF EXISTS `saasowner_batch17_marker`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `saasowner_batch17_marker` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `checked_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saasowner_batch17_marker`
--

LOCK TABLES `saasowner_batch17_marker` WRITE;
/*!40000 ALTER TABLE `saasowner_batch17_marker` DISABLE KEYS */;
/*!40000 ALTER TABLE `saasowner_batch17_marker` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `safety_location_events`
--

DROP TABLE IF EXISTS `safety_location_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `safety_location_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `event_type` enum('gate_in','gate_out','sos','ping_request','ping_response') NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `accuracy` decimal(10,2) DEFAULT NULL,
  `maps_url` varchar(255) DEFAULT NULL,
  `source_ref_id` bigint(20) unsigned DEFAULT NULL,
  `created_by_user_id` int(10) unsigned DEFAULT NULL,
  `responded_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_siswa_event` (`id_siswa`,`event_type`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=120 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `safety_location_events`
--

LOCK TABLES `safety_location_events` WRITE;
/*!40000 ALTER TABLE `safety_location_events` DISABLE KEYS */;
INSERT INTO `safety_location_events` VALUES
(8,100811,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 00:12:50'),
(9,100811,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 00:12:50'),
(16,100837,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 00:14:29'),
(17,100837,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 00:14:29'),
(36,100867,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 00:18:03'),
(37,100867,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 00:18:03'),
(42,100907,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 01:15:35'),
(43,100907,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 01:15:35'),
(48,100933,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 01:18:17'),
(49,100933,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 01:18:18'),
(54,100959,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 01:48:02'),
(55,100959,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 01:48:02'),
(76,101473,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 02:33:24'),
(77,101473,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 02:33:24'),
(82,101536,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 02:36:55'),
(83,101536,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 02:36:55'),
(88,101599,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 02:39:40'),
(89,101599,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 02:39:40'),
(90,101651,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 12:31:59'),
(91,101651,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 12:31:59'),
(106,101934,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 20:27:52'),
(107,101934,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 20:27:52'),
(112,101995,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 20:34:16'),
(113,101995,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 20:34:16'),
(114,102007,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 22:48:45'),
(115,102007,'gate_in',NULL,NULL,NULL,NULL,NULL,1,NULL,'2026-12-01 22:48:45');
/*!40000 ALTER TABLE `safety_location_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `safety_sos_events`
--

DROP TABLE IF EXISTS `safety_sos_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `safety_sos_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) DEFAULT NULL,
  `reported_by_user_id` int(10) unsigned NOT NULL,
  `source` enum('student','staff') NOT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `accuracy` decimal(10,2) DEFAULT NULL,
  `maps_url` varchar(255) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `status` enum('active','resolved','cancelled') NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_status_source` (`status`,`source`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `safety_sos_events`
--

LOCK TABLES `safety_sos_events` WRITE;
/*!40000 ALTER TABLE `safety_sos_events` DISABLE KEYS */;
INSERT INTO `safety_sos_events` VALUES
(8,NULL,2482,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 00:17:38',NULL),
(10,NULL,2505,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 00:17:57',NULL),
(12,NULL,2646,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 01:15:29',NULL),
(14,NULL,2735,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 01:18:11',NULL),
(16,NULL,2824,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 01:47:55',NULL),
(18,NULL,2913,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 02:18:15',NULL),
(20,NULL,3008,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 02:21:22',NULL),
(22,NULL,3108,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 02:29:26',NULL),
(24,NULL,3199,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 02:30:39',NULL),
(26,NULL,3286,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 02:33:13',NULL),
(28,NULL,3375,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 02:36:45',NULL),
(30,NULL,3464,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 02:39:29',NULL),
(32,NULL,3583,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 16:36:34',NULL),
(34,NULL,3590,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 16:40:08',NULL),
(36,NULL,3597,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 16:40:42',NULL),
(38,NULL,3624,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 20:27:41',NULL),
(40,NULL,3709,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-01 20:34:05',NULL),
(42,NULL,3802,'staff',-6.2500000,106.7100000,18.00,'https://maps.google.com/?q=-6.25,106.71','Medis lapangan','active','2026-12-02 12:37:03',NULL);
/*!40000 ALTER TABLE `safety_sos_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `safety_support_tickets`
--

DROP TABLE IF EXISTS `safety_support_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `safety_support_tickets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `ticket_type` varchar(40) NOT NULL,
  `source_ref_id` bigint(20) unsigned DEFAULT NULL,
  `assigned_to_user_id` int(10) unsigned DEFAULT NULL,
  `status` enum('open','pending','resolved') NOT NULL DEFAULT 'open',
  `note` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_siswa_status` (`id_siswa`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `safety_support_tickets`
--

LOCK TABLES `safety_support_tickets` WRITE;
/*!40000 ALTER TABLE `safety_support_tickets` DISABLE KEYS */;
/*!40000 ALTER TABLE `safety_support_tickets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `safety_tppk_reports`
--

DROP TABLE IF EXISTS `safety_tppk_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `safety_tppk_reports` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) DEFAULT NULL,
  `reporter_user_id` int(10) unsigned DEFAULT NULL,
  `reporter_student_id` int(11) DEFAULT NULL,
  `category` varchar(30) NOT NULL,
  `summary` text NOT NULL,
  `is_anonymous` tinyint(1) NOT NULL DEFAULT 0,
  `evidence_path` varchar(255) DEFAULT NULL,
  `evidence_name` varchar(255) DEFAULT NULL,
  `status` enum('investigasi','pendampingan','selesai') NOT NULL DEFAULT 'investigasi',
  `assigned_to_user_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_status_created` (`status`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `safety_tppk_reports`
--

LOCK TABLES `safety_tppk_reports` WRITE;
/*!40000 ALTER TABLE `safety_tppk_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `safety_tppk_reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `safety_truancy_alerts`
--

DROP TABLE IF EXISTS `safety_truancy_alerts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `safety_truancy_alerts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_mapel` int(11) DEFAULT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `jam_ke` tinyint(3) unsigned DEFAULT NULL,
  `tanggal` date NOT NULL,
  `detected_at` datetime NOT NULL,
  `status_kbm` varchar(30) NOT NULL,
  `handling_status` enum('open','investigating','resolved') NOT NULL DEFAULT 'open',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_siswa_tanggal` (`id_siswa`,`tanggal`),
  KEY `idx_handling` (`handling_status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `safety_truancy_alerts`
--

LOCK TABLES `safety_truancy_alerts` WRITE;
/*!40000 ALTER TABLE `safety_truancy_alerts` DISABLE KEYS */;
/*!40000 ALTER TABLE `safety_truancy_alerts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sarpras_inventaris`
--

DROP TABLE IF EXISTS `sarpras_inventaris`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sarpras_inventaris` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `kode_barang` varchar(50) NOT NULL,
  `nama_barang` varchar(200) NOT NULL,
  `kategori` enum('ruang_bangunan','mebel','elektronik_it','lab_peraga','buku_perpus','habis_pakai') NOT NULL DEFAULT 'mebel',
  `lokasi_ruang` varchar(120) NOT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `satuan` varchar(30) NOT NULL DEFAULT 'Unit',
  `tahun_perolehan` year(4) DEFAULT 2024,
  `sumber_dana` varchar(80) DEFAULT 'BOS / Yayasan',
  `nilai_perolehan` bigint(20) NOT NULL DEFAULT 0,
  `kondisi` enum('baik','rusak_ringan','rusak_berat') NOT NULL DEFAULT 'baik',
  `keterangan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_kat_kondisi` (`kategori`,`kondisi`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sarpras_inventaris`
--

LOCK TABLES `sarpras_inventaris` WRITE;
/*!40000 ALTER TABLE `sarpras_inventaris` DISABLE KEYS */;
/*!40000 ALTER TABLE `sarpras_inventaris` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sarpras_pemeliharaan`
--

DROP TABLE IF EXISTS `sarpras_pemeliharaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sarpras_pemeliharaan` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_inventaris` int(11) DEFAULT NULL,
  `jenis` enum('perbaikan','perawatan_berkala','inspeksi_7k') NOT NULL DEFAULT 'perbaikan',
  `tanggal_lapor` date NOT NULL,
  `pelapor` varchar(120) DEFAULT NULL,
  `uraian` text NOT NULL,
  `biaya` bigint(20) NOT NULL DEFAULT 0,
  `status` enum('dilaporkan','diproses','selesai') NOT NULL DEFAULT 'dilaporkan',
  `catatan_penyelesaian` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_status` (`id_tp`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sarpras_pemeliharaan`
--

LOCK TABLES `sarpras_pemeliharaan` WRITE;
/*!40000 ALTER TABLE `sarpras_pemeliharaan` DISABLE KEYS */;
/*!40000 ALTER TABLE `sarpras_pemeliharaan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sarpras_peminjaman`
--

DROP TABLE IF EXISTS `sarpras_peminjaman`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sarpras_peminjaman` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_inventaris` int(11) DEFAULT NULL,
  `nama_fasilitas` varchar(180) NOT NULL,
  `peminjam_nama` varchar(120) NOT NULL,
  `keperluan` varchar(255) NOT NULL,
  `tanggal_pinjam` date NOT NULL,
  `tanggal_kembali` date DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `status` enum('diajukan','dipinjam','dikembalikan') NOT NULL DEFAULT 'dipinjam',
  `catatan` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_status` (`id_tp`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=102 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sarpras_peminjaman`
--

LOCK TABLES `sarpras_peminjaman` WRITE;
/*!40000 ALTER TABLE `sarpras_peminjaman` DISABLE KEYS */;
/*!40000 ALTER TABLE `sarpras_peminjaman` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sarpras_proker`
--

DROP TABLE IF EXISTS `sarpras_proker`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sarpras_proker` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `siklus` enum('tahunan','semester','bulanan','mingguan','harian') NOT NULL DEFAULT 'semester',
  `bidang` varchar(80) NOT NULL DEFAULT 'Sarana Prasarana',
  `nama_program` varchar(255) NOT NULL,
  `indikator_mutu` varchar(255) DEFAULT NULL,
  `regulasi_acuan` varchar(180) DEFAULT NULL,
  `target_waktu` varchar(100) DEFAULT NULL,
  `pic_nama` varchar(120) DEFAULT 'Wakamad Sarpras',
  `status` enum('belum','berjalan','selesai','tertunda') NOT NULL DEFAULT 'belum',
  `realisasi_persen` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `catatan` text DEFAULT NULL,
  `urutan` int(11) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_siklus` (`id_tp`,`siklus`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sarpras_proker`
--

LOCK TABLES `sarpras_proker` WRITE;
/*!40000 ALTER TABLE `sarpras_proker` DISABLE KEYS */;
/*!40000 ALTER TABLE `sarpras_proker` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sarpras_usulan`
--

DROP TABLE IF EXISTS `sarpras_usulan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sarpras_usulan` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `jenis` enum('pengadaan','penghapusan') NOT NULL DEFAULT 'pengadaan',
  `nomor_dokumen` varchar(80) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `nama_item` varchar(200) NOT NULL,
  `spesifikasi_alasan` text DEFAULT NULL,
  `jumlah` int(11) NOT NULL DEFAULT 1,
  `estimasi_nilai` bigint(20) NOT NULL DEFAULT 0,
  `prioritas` enum('tinggi','sedang','rendah') NOT NULL DEFAULT 'sedang',
  `status` enum('diusulkan','disetujui','terealisasi','ditolak') NOT NULL DEFAULT 'diusulkan',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tp_jenis` (`id_tp`,`jenis`)
) ENGINE=InnoDB AUTO_INCREMENT=54 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sarpras_usulan`
--

LOCK TABLES `sarpras_usulan` WRITE;
/*!40000 ALTER TABLE `sarpras_usulan` DISABLE KEYS */;
/*!40000 ALTER TABLE `sarpras_usulan` ENABLE KEYS */;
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
-- Table structure for table `sdm_izin_cuti`
--

DROP TABLE IF EXISTS `sdm_izin_cuti`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sdm_izin_cuti` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pegawai` int(11) NOT NULL,
  `jenis` enum('izin','sakit','cuti_tahunan','cuti_melahirkan','dinas_luar') NOT NULL DEFAULT 'izin',
  `tanggal_mulai` date NOT NULL,
  `tanggal_selesai` date NOT NULL,
  `alasan` text NOT NULL,
  `bukti_url` varchar(500) DEFAULT NULL,
  `status` enum('menunggu','disetujui','ditolak') DEFAULT 'menunggu',
  `approved_by` int(11) DEFAULT NULL,
  `catatan_approval` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sdm_cuti_peg` (`id_pegawai`,`status`)
) ENGINE=InnoDB AUTO_INCREMENT=47 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sdm_izin_cuti`
--

LOCK TABLES `sdm_izin_cuti` WRITE;
/*!40000 ALTER TABLE `sdm_izin_cuti` DISABLE KEYS */;
/*!40000 ALTER TABLE `sdm_izin_cuti` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sdm_pegawai_profil`
--

DROP TABLE IF EXISTS `sdm_pegawai_profil`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sdm_pegawai_profil` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `jenis_ptk` enum('guru','tendik') NOT NULL DEFAULT 'guru',
  `id_guru` int(11) DEFAULT NULL,
  `nama_lengkap` varchar(150) NOT NULL,
  `nip` varchar(50) DEFAULT NULL,
  `nuptk_pegid` varchar(50) DEFAULT NULL,
  `jabatan` varchar(120) DEFAULT 'Guru Mata Pelajaran',
  `unit_kerja` varchar(100) DEFAULT 'Akademik',
  `status_kepegawaian` enum('PNS','PPPK','GTY','GTT','PTY','PTT') DEFAULT 'GTY',
  `pangkat_golongan` varchar(50) DEFAULT NULL,
  `pendidikan_terakhir` varchar(50) DEFAULT 'S1',
  `sertifikasi` enum('sudah','belum') DEFAULT 'belum',
  `tmt_kerja` date DEFAULT NULL,
  `no_hp` varchar(30) DEFAULT NULL,
  `email` varchar(120) DEFAULT NULL,
  `status_aktif` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sdm_id_guru` (`id_guru`),
  KEY `idx_sdm_jenis` (`jenis_ptk`,`status_aktif`)
) ENGINE=InnoDB AUTO_INCREMENT=239 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sdm_pegawai_profil`
--

LOCK TABLES `sdm_pegawai_profil` WRITE;
/*!40000 ALTER TABLE `sdm_pegawai_profil` DISABLE KEYS */;
INSERT INTO `sdm_pegawai_profil` VALUES
(198,'guru',1828,'Baseline Guru','BASE-GURU',NULL,'Guru Mata Pelajaran','Pendidik','GTY',NULL,'S1','belum',NULL,'','',1,'2026-12-01 02:33:53'),
(204,'guru',1879,'Baseline Guru','BASE-GURU',NULL,'Guru Mata Pelajaran','Pendidik','GTY',NULL,'S1','belum',NULL,'','',1,'2026-12-01 02:37:19'),
(210,'guru',1930,'Baseline Guru','BASE-GURU',NULL,'Guru Mata Pelajaran','Pendidik','GTY',NULL,'S1','belum',NULL,'','',1,'2026-12-01 02:40:07'),
(216,'guru',1974,'Baseline Guru','BASE-GURU',NULL,'Guru Mata Pelajaran','Pendidik','GTY',NULL,'S1','belum',NULL,'','',1,'2026-12-01 12:32:23'),
(222,'guru',2056,'Baseline Guru','BASE-GURU',NULL,'Guru Mata Pelajaran','Pendidik','GTY',NULL,'S1','belum',NULL,'','',1,'2026-12-01 20:28:17'),
(228,'guru',2102,'Baseline Guru','BASE-GURU',NULL,'Guru Mata Pelajaran','Pendidik','GTY',NULL,'S1','belum',NULL,'','',1,'2026-12-01 20:34:35');
/*!40000 ALTER TABLE `sdm_pegawai_profil` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sdm_pkg_diklat`
--

DROP TABLE IF EXISTS `sdm_pkg_diklat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sdm_pkg_diklat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pegawai` int(11) NOT NULL,
  `kategori` enum('pkg_skp','diklat_pkb') NOT NULL DEFAULT 'pkg_skp',
  `tahun` int(4) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `penyelenggara` varchar(150) DEFAULT NULL,
  `jp_diklat` int(11) DEFAULT 0,
  `skor_pkg` decimal(5,2) DEFAULT NULL,
  `predikat` varchar(50) DEFAULT NULL,
  `bukti_url` varchar(500) DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sdm_pkg_peg` (`id_pegawai`,`kategori`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sdm_pkg_diklat`
--

LOCK TABLES `sdm_pkg_diklat` WRITE;
/*!40000 ALTER TABLE `sdm_pkg_diklat` DISABLE KEYS */;
/*!40000 ALTER TABLE `sdm_pkg_diklat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sdm_presensi_harian`
--

DROP TABLE IF EXISTS `sdm_presensi_harian`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sdm_presensi_harian` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_pegawai` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jam_masuk` time DEFAULT NULL,
  `jam_pulang` time DEFAULT NULL,
  `status` enum('hadir','terlambat','izin','sakit','cuti','dinas_luar','alpha') NOT NULL DEFAULT 'hadir',
  `keterangan` varchar(255) DEFAULT NULL,
  `dicatat_oleh` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_sdm_presensi` (`id_pegawai`,`tanggal`),
  KEY `idx_sdm_presensi_tgl` (`tanggal`)
) ENGINE=InnoDB AUTO_INCREMENT=99 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sdm_presensi_harian`
--

LOCK TABLES `sdm_presensi_harian` WRITE;
/*!40000 ALTER TABLE `sdm_presensi_harian` DISABLE KEYS */;
/*!40000 ALTER TABLE `sdm_presensi_harian` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sdm_substitusi_piket`
--

DROP TABLE IF EXISTS `sdm_substitusi_piket`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sdm_substitusi_piket` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) DEFAULT NULL,
  `id_smt` int(11) DEFAULT NULL,
  `tanggal` date NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_mapel` int(11) NOT NULL,
  `jam_ke` varchar(30) DEFAULT '1-2',
  `id_guru_berhalangan` int(11) NOT NULL,
  `id_guru_pengganti` int(11) NOT NULL,
  `alasan` varchar(200) DEFAULT NULL,
  `materi_penugasan` text DEFAULT NULL,
  `status` enum('terjadwal','terlaksana','batal') DEFAULT 'terjadwal',
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sdm_sub_tgl` (`tanggal`)
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sdm_substitusi_piket`
--

LOCK TABLES `sdm_substitusi_piket` WRITE;
/*!40000 ALTER TABLE `sdm_substitusi_piket` DISABLE KEYS */;
/*!40000 ALTER TABLE `sdm_substitusi_piket` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `setting`
--

DROP TABLE IF EXISTS `setting`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `setting` (
  `id_setting` int(11) NOT NULL AUTO_INCREMENT,
  `kode_sekolah` varchar(10) DEFAULT NULL,
  `sekolah` varchar(50) DEFAULT NULL,
  `npsn` varchar(10) DEFAULT NULL,
  `nss` varchar(20) DEFAULT NULL,
  `jenjang` int(11) DEFAULT NULL,
  `kepsek` varchar(50) DEFAULT NULL,
  `nip` varchar(30) DEFAULT NULL,
  `tanda_tangan` longtext DEFAULT NULL,
  `alamat` longtext DEFAULT NULL,
  `desa` varchar(100) DEFAULT NULL,
  `kecamatan` varchar(50) DEFAULT NULL,
  `kota` varchar(30) DEFAULT NULL,
  `provinsi` varchar(100) DEFAULT NULL,
  `kode_pos` int(11) DEFAULT NULL,
  `telp` varchar(20) DEFAULT NULL,
  `fax` varchar(20) DEFAULT NULL,
  `web` varchar(50) DEFAULT NULL,
  `email` varchar(50) DEFAULT NULL,
  `nama_aplikasi` varchar(100) DEFAULT NULL,
  `logo_kanan` longtext DEFAULT NULL,
  `logo_kiri` longtext DEFAULT NULL,
  `versi` varchar(10) DEFAULT NULL,
  `ip_server` varchar(100) DEFAULT NULL,
  `waktu` varchar(50) DEFAULT NULL,
  `server` varchar(50) DEFAULT NULL,
  `id_server` varchar(50) DEFAULT NULL,
  `sekolah_id` varchar(50) DEFAULT NULL,
  `db_versi` varchar(10) DEFAULT NULL,
  `satuan_pendidikan` varchar(1) DEFAULT NULL,
  `jenjang_label` varchar(50) DEFAULT NULL,
  `naungan` varchar(50) DEFAULT NULL,
  `kabupaten` varchar(100) DEFAULT NULL,
  `kota_rapor` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id_setting`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `setting`
--

LOCK TABLES `setting` WRITE;
/*!40000 ALTER TABLE `setting` DISABLE KEYS */;
INSERT INTO `setting` VALUES
(1,NULL,'demo',NULL,NULL,3,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'NOS',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'2',NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `setting` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `siswa_proyek_portofolio`
--

DROP TABLE IF EXISTS `siswa_proyek_portofolio`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `siswa_proyek_portofolio` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `id_guru_pembimbing` int(11) DEFAULT NULL,
  `id_kelas` int(11) DEFAULT NULL,
  `judul` varchar(255) NOT NULL,
  `tipe_karya` enum('pbl_proyek','p5_ppra','karya_tulis_ilmiah','karya_seni_sastra','inovasi_teknologi','portofolio_kejuruan') DEFAULT 'pbl_proyek',
  `mata_pelajaran` varchar(100) DEFAULT NULL,
  `tema_p5` varchar(150) DEFAULT NULL,
  `deskripsi_masalah` text DEFAULT NULL,
  `solusi_inovasi` longtext DEFAULT NULL,
  `hasil_refleksi` text DEFAULT NULL,
  `anggota_kelompok` text DEFAULT NULL,
  `file_gdrive_url` varchar(500) DEFAULT NULL,
  `cover_gdrive_url` varchar(500) DEFAULT NULL,
  `video_youtube_url` varchar(500) DEFAULT NULL,
  `nilai_angka` decimal(5,2) DEFAULT NULL,
  `catatan_guru` text DEFAULT NULL,
  `status_kurasi` enum('draf','diajukan','perbaikan','disetujui','diterbitkan_perpus') DEFAULT 'draf',
  `is_published_portal` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_proyek_siswa` (`id_siswa`),
  KEY `idx_proyek_guru` (`id_guru_pembimbing`)
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `siswa_proyek_portofolio`
--

LOCK TABLES `siswa_proyek_portofolio` WRITE;
/*!40000 ALTER TABLE `siswa_proyek_portofolio` DISABLE KEYS */;
/*!40000 ALTER TABLE `siswa_proyek_portofolio` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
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
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `smk_pkl_placement`
--

LOCK TABLES `smk_pkl_placement` WRITE;
/*!40000 ALTER TABLE `smk_pkl_placement` DISABLE KEYS */;
/*!40000 ALTER TABLE `smk_pkl_placement` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `thf_pembiasaan`
--

DROP TABLE IF EXISTS `thf_pembiasaan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `thf_pembiasaan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_kelas` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `sholat_dhuha` tinyint(1) DEFAULT 0,
  `sholat_berjamaah` tinyint(1) DEFAULT 0,
  `tadarus_literasi` tinyint(1) DEFAULT 0,
  `infaq_peduli` tinyint(1) DEFAULT 0,
  `adab_disiplin` tinyint(1) DEFAULT 1,
  `catatan` varchar(255) DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_thf_pembiasaan` (`id_siswa`,`tanggal`),
  KEY `idx_thf_pemb_kelas` (`id_kelas`,`tanggal`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `thf_pembiasaan`
--

LOCK TABLES `thf_pembiasaan` WRITE;
/*!40000 ALTER TABLE `thf_pembiasaan` DISABLE KEYS */;
/*!40000 ALTER TABLE `thf_pembiasaan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `thf_setoran`
--

DROP TABLE IF EXISTS `thf_setoran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `thf_setoran` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_tp` int(11) NOT NULL,
  `id_smt` int(11) NOT NULL,
  `id_siswa` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `jenis` enum('ziyadah','murojaah','tahsin') NOT NULL DEFAULT 'ziyadah',
  `juz` int(2) NOT NULL DEFAULT 30,
  `surah` varchar(100) NOT NULL,
  `ayat_mulai` int(4) NOT NULL DEFAULT 1,
  `ayat_selesai` int(4) NOT NULL DEFAULT 10,
  `predikat` enum('Mumtaz','Jayyid Jiddan','Jayyid','Perlu Pembinaan') DEFAULT 'Jayyid Jiddan',
  `catatan_ustadz` varchar(255) DEFAULT NULL,
  `id_guru_penguji` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_thf_setoran_siswa` (`id_siswa`,`id_tp`,`id_smt`),
  KEY `idx_thf_setoran_tgl` (`tanggal`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `thf_setoran`
--

LOCK TABLES `thf_setoran` WRITE;
/*!40000 ALTER TABLE `thf_setoran` DISABLE KEYS */;
/*!40000 ALTER TABLE `thf_setoran` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tu_disposisi`
--

DROP TABLE IF EXISTS `tu_disposisi`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tu_disposisi` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_surat` int(11) NOT NULL,
  `dari_user_id` int(11) DEFAULT NULL,
  `kepada_jabatan` varchar(120) NOT NULL,
  `kepada_guru_id` int(11) DEFAULT NULL,
  `instruksi` text NOT NULL,
  `batas_waktu` date DEFAULT NULL,
  `status_tindak_lanjut` enum('menunggu','diproses','selesai') DEFAULT 'menunggu',
  `catatan_pelaksana` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_tu_disp_surat` (`id_surat`)
) ENGINE=InnoDB AUTO_INCREMENT=78 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tu_disposisi`
--

LOCK TABLES `tu_disposisi` WRITE;
/*!40000 ALTER TABLE `tu_disposisi` DISABLE KEYS */;
/*!40000 ALTER TABLE `tu_disposisi` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tu_klasifikasi_surat`
--

DROP TABLE IF EXISTS `tu_klasifikasi_surat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tu_klasifikasi_surat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode` varchar(20) NOT NULL,
  `nama_klasifikasi` varchar(120) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tu_klasifikasi_kode` (`kode`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tu_klasifikasi_surat`
--

LOCK TABLES `tu_klasifikasi_surat` WRITE;
/*!40000 ALTER TABLE `tu_klasifikasi_surat` DISABLE KEYS */;
INSERT INTO `tu_klasifikasi_surat` VALUES
(1,'005','Undangan Resmi','Undangan rapat dinas, wali murid, kegiatan'),
(2,'094','Surat Tugas & Perjalanan Dinas','Penugasan guru/staf, delegasi lomba, diklat'),
(3,'421','Pendidikan & Kesiswaan','Surat keterangan aktif, kelakuan baik, mutasi, SKL'),
(4,'422','Administrasi Sekolah / Kurikulum','SK pembagian tugas, kalender, jadwal ujian'),
(5,'800','Kepegawaian (GTK)','SK pengangkatan, cuti, rekomendasi guru/tendik'),
(6,'900','Keuangan & Sarpras','Permohonan bantuan, berita acara, laporan BOS');
/*!40000 ALTER TABLE `tu_klasifikasi_surat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tu_surat`
--

DROP TABLE IF EXISTS `tu_surat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tu_surat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `jenis` enum('masuk','keluar') NOT NULL DEFAULT 'keluar',
  `nomor_surat` varchar(120) NOT NULL,
  `kode_klasifikasi` varchar(20) DEFAULT '421',
  `nomor_urut` int(11) DEFAULT NULL,
  `tahun` int(4) NOT NULL,
  `tanggal_surat` date NOT NULL,
  `tanggal_terima` date DEFAULT NULL,
  `pengirim_tujuan` varchar(200) NOT NULL,
  `perihal` varchar(255) NOT NULL,
  `ringkasan` text DEFAULT NULL,
  `sifat` enum('biasa','penting','segera','rahasia') DEFAULT 'biasa',
  `status` enum('draft','tercatat','disposisi','selesai','arsip') DEFAULT 'tercatat',
  `file_lampiran_url` varchar(500) DEFAULT NULL,
  `isi_surat_html` mediumtext DEFAULT NULL,
  `id_siswa_terkait` int(11) DEFAULT NULL,
  `id_guru_terkait` int(11) DEFAULT NULL,
  `verify_token` varchar(64) NOT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tu_verify_token` (`verify_token`),
  KEY `idx_tu_surat_jenis_tahun` (`jenis`,`tahun`)
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tu_surat`
--

LOCK TABLES `tu_surat` WRITE;
/*!40000 ALTER TABLE `tu_surat` DISABLE KEYS */;
/*!40000 ALTER TABLE `tu_surat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tu_template_surat`
--

DROP TABLE IF EXISTS `tu_template_surat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tu_template_surat` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `kode_template` varchar(50) NOT NULL,
  `nama_template` varchar(150) NOT NULL,
  `kode_klasifikasi` varchar(20) NOT NULL DEFAULT '421',
  `perihal_default` varchar(200) NOT NULL,
  `body_html` mediumtext NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tu_tpl_kode` (`kode_template`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tu_template_surat`
--

LOCK TABLES `tu_template_surat` WRITE;
/*!40000 ALTER TABLE `tu_template_surat` DISABLE KEYS */;
INSERT INTO `tu_template_surat` VALUES
(1,'sk_aktif_siswa','Surat Keterangan Aktif Siswa','421','Surat Keterangan Siswa Aktif','<p>Yang bertanda tangan di bawah ini Kepala {{SEKOLAH}} menerangkan dengan sesungguhnya bahwa:</p><table style=\"margin:10px 0 10px 24px;\"><tr><td style=\"width:150px;\">Nama Lengkap</td><td>: <strong>{{NAMA_SISWA}}</strong></td></tr><tr><td>NIS / NISN</td><td>: {{NIS}} / {{NISN}}</td></tr><tr><td>Kelas / Rombel</td><td>: {{KELAS}}</td></tr></table><p>Adalah benar-benar peserta didik aktif pada {{SEKOLAH}} Tahun Pelajaran {{TAHUN_PELAJARAN}}. Demikian surat keterangan ini dibuat untuk dipergunakan sebagaimana mestinya.</p>'),
(2,'sk_kelakuan_baik','Surat Keterangan Berkelakuan Baik','421','Surat Keterangan Berkelakuan Baik','<p>Yang bertanda tangan di bawah ini Kepala {{SEKOLAH}} menerangkan bahwa:</p><table style=\"margin:10px 0 10px 24px;\"><tr><td style=\"width:150px;\">Nama Lengkap</td><td>: <strong>{{NAMA_SISWA}}</strong></td></tr><tr><td>NIS / NISN</td><td>: {{NIS}} / {{NISN}}</td></tr><tr><td>Kelas</td><td>: {{KELAS}}</td></tr></table><p>Sepanjang pengamatan dan catatan pembinaan kesiswaan selama menempuh pendidikan di {{SEKOLAH}}, yang bersangkutan <strong>berkelakuan baik</strong> serta tidak pernah terlibat pelanggaran tata tertib berat.</p><p>Demikian surat keterangan ini diberikan agar dapat dipergunakan sebagaimana mestinya.</p>'),
(3,'surat_tugas_guru','Surat Tugas Guru / Tendik','094','Surat Tugas Dinas','<p>Kepala {{SEKOLAH}} dengan ini menugaskan kepada:</p><table style=\"margin:10px 0 10px 24px;\"><tr><td style=\"width:150px;\">Nama</td><td>: <strong>{{NAMA_GURU}}</strong></td></tr><tr><td>NIP / NUPTK</td><td>: {{NIP_GURU}}</td></tr><tr><td>Jabatan</td><td>: Pendidik / Tenaga Kependidikan</td></tr></table><p>Untuk melaksanakan tugas kedinasan sesuai agenda: <strong>{{KETERANGAN_TAMBAHAN}}</strong>. Setelah melaksanakan tugas agar menyampaikan laporan hasil kegiatan kepada Kepala Sekolah/Madrasah.</p>'),
(4,'undangan_wali','Surat Undangan Rapat Orang Tua / Wali','005','Undangan Pertemuan Orang Tua / Wali Murid','<p>Dengan hormat,</p><p>Sehubungan dengan agenda peningkatan mutu pembelajaran dan sinergi sekolah dengan keluarga di {{SEKOLAH}}, kami mengundang Bapak/Ibu Orang Tua/Wali Peserta Didik untuk hadir pada pertemuan yang membahas: <strong>{{KETERANGAN_TAMBAHAN}}</strong>.</p><p>Atas perhatian dan kehadiran Bapak/Ibu tepat waktu, kami ucapkan terima kasih.</p>');
/*!40000 ALTER TABLE `tu_template_surat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uks_kunjungan`
--

DROP TABLE IF EXISTS `uks_kunjungan`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `uks_kunjungan` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keluhan` varchar(255) NOT NULL,
  `tindakan_obat` varchar(255) DEFAULT NULL,
  `status_pulang` enum('kembali_kelas','istirahat_uks','dijemput_ortu','rujuk_faskes') DEFAULT 'kembali_kelas',
  `petugas` varchar(120) DEFAULT NULL,
  `created_by` int(11) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_uks_kunj_tgl` (`tanggal`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uks_kunjungan`
--

LOCK TABLES `uks_kunjungan` WRITE;
/*!40000 ALTER TABLE `uks_kunjungan` DISABLE KEYS */;
/*!40000 ALTER TABLE `uks_kunjungan` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `uks_rekam_medis`
--

DROP TABLE IF EXISTS `uks_rekam_medis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `uks_rekam_medis` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `id_siswa` int(11) NOT NULL,
  `golongan_darah` varchar(10) DEFAULT '-',
  `tinggi_cm` decimal(5,1) DEFAULT NULL,
  `berat_kg` decimal(5,1) DEFAULT NULL,
  `riwayat_alergi` varchar(255) DEFAULT NULL,
  `penyakit_kronis` varchar(255) DEFAULT NULL,
  `kontak_darurat` varchar(120) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_uks_siswa` (`id_siswa`)
) ENGINE=InnoDB AUTO_INCREMENT=75 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `uks_rekam_medis`
--

LOCK TABLES `uks_rekam_medis` WRITE;
/*!40000 ALTER TABLE `uks_rekam_medis` DISABLE KEYS */;
/*!40000 ALTER TABLE `uks_rekam_medis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `email` varchar(254) DEFAULT NULL,
  `activation_selector` varchar(255) DEFAULT NULL,
  `activation_code` varchar(255) DEFAULT NULL,
  `forgotten_password_selector` varchar(255) DEFAULT NULL,
  `forgotten_password_code` varchar(255) DEFAULT NULL,
  `forgotten_password_time` int(10) unsigned DEFAULT NULL,
  `remember_selector` varchar(255) DEFAULT NULL,
  `remember_code` varchar(255) DEFAULT NULL,
  `created_on` int(10) unsigned NOT NULL,
  `last_login` int(10) unsigned DEFAULT NULL,
  `active` tinyint(3) unsigned DEFAULT NULL,
  `first_name` varchar(50) DEFAULT NULL,
  `last_name` varchar(50) DEFAULT NULL,
  `company` varchar(100) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `id_user` (`id`) USING BTREE,
  UNIQUE KEY `username_idx` (`username`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3807 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'127.0.0.1','admin','$2y$12$8JWaXzlYjaXRNK3J7WHBveuJsxb1w1YZLJZBRl.B.7WpecXSjMkRu','admin@demo.nos.mabojongjati.duckdns.org',NULL,NULL,NULL,NULL,NULL,NULL,NULL,1795628995,1796189820,1,'Administrator',NULL,NULL,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users_groups`
--

DROP TABLE IF EXISTS `users_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users_groups` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `group_id` mediumint(8) unsigned NOT NULL,
  PRIMARY KEY (`id`) USING BTREE,
  UNIQUE KEY `uc_users_groups` (`user_id`,`group_id`) USING BTREE,
  KEY `fk_users_groups_users1_idx` (`user_id`) USING BTREE,
  KEY `fk_users_groups_groups1_idx` (`group_id`) USING BTREE
) ENGINE=InnoDB AUTO_INCREMENT=3957 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users_groups`
--

LOCK TABLES `users_groups` WRITE;
/*!40000 ALTER TABLE `users_groups` DISABLE KEYS */;
INSERT INTO `users_groups` VALUES
(1,1,1);
/*!40000 ALTER TABLE `users_groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users_profile`
--

DROP TABLE IF EXISTS `users_profile`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users_profile` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nama_lengkap` mediumtext NOT NULL,
  `jabatan` mediumtext DEFAULT NULL,
  `level_access` int(11) NOT NULL DEFAULT 0,
  `foto` mediumtext DEFAULT NULL,
  PRIMARY KEY (`id_user`) USING BTREE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci ROW_FORMAT=DYNAMIC;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users_profile`
--

LOCK TABLES `users_profile` WRITE;
/*!40000 ALTER TABLE `users_profile` DISABLE KEYS */;
/*!40000 ALTER TABLE `users_profile` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wa_config`
--

DROP TABLE IF EXISTS `wa_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wa_config` (
  `id` tinyint(3) unsigned NOT NULL,
  `mode` enum('app_only','self_hosted_bridge','cloud_api') NOT NULL DEFAULT 'app_only',
  `provider` enum('fonnte','wablas','woowa','custom_http') NOT NULL DEFAULT 'fonnte',
  `api_url` varchar(255) NOT NULL DEFAULT 'https://api.fonnte.com/send',
  `api_token` text DEFAULT NULL,
  `sender_number` varchar(30) DEFAULT NULL,
  `bridge_host` varchar(100) NOT NULL DEFAULT '127.0.0.1',
  `bridge_port` int(11) NOT NULL DEFAULT 3105,
  `bridge_secret` varchar(64) NOT NULL,
  `jeda_min_detik` int(11) NOT NULL DEFAULT 3,
  `jeda_maks_detik` int(11) NOT NULL DEFAULT 6,
  `maks_percobaan` int(11) NOT NULL DEFAULT 3,
  `tpl_masuk_tepat` text DEFAULT NULL,
  `tpl_masuk_telat` text DEFAULT NULL,
  `tpl_izin_pulang` text DEFAULT NULL,
  `tpl_pulang` text DEFAULT NULL,
  `tpl_cutoff_alfa` text DEFAULT NULL,
  `tpl_bolos_kbm` text DEFAULT NULL,
  `tpl_guru_kosong` text DEFAULT NULL,
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wa_config`
--

LOCK TABLES `wa_config` WRITE;
/*!40000 ALTER TABLE `wa_config` DISABLE KEYS */;
INSERT INTO `wa_config` VALUES
(1,'app_only','fonnte','https://api.fonnte.com/send',NULL,NULL,'127.0.0.1',3105,'1dcae2d18c67af2ef76a53f3a42dcd83',3,6,3,'Assalamu\'alaikum Bapak/Ibu, menginformasikan bahwa ananda *{nama}* ({kelas}) telah tiba di {sekolah} pada {hari_tanggal} pukul *{jam} WIB* (Tepat Waktu). Terima kasih.','Assalamu\'alaikum Bapak/Ibu, ananda *{nama}* ({kelas}) telah tiba di {sekolah} pada {hari_tanggal} pukul *{jam} WIB* dengan catatan *Terlambat {menit} menit*. Mohon kerja sama Bapak/Ibu untuk mengingatkan keberangkatan lebih awal.','Informasi {sekolah}: ananda *{nama}* ({kelas}) diizinkan pulang lebih awal pada {hari_tanggal} pukul *{jam} WIB* dengan alasan *{alasan}* atas sepengetahuan Guru Piket.','Alhamdulillah, ananda *{nama}* ({kelas}) telah selesai mengikuti KBM dan melakukan presensi pulang pukul *{jam} WIB*. Hati-hati di jalan.','Assalamu\'alaikum Bapak/Ibu, hingga pukul *{jam} WIB* ananda *{nama}* ({kelas}) tercatat belum melakukan presensi kehadiran di {sekolah}. Mohon konfirmasi kepada Wali Kelas/TU apabila ananda berhalangan hadir (Sakit/Izin).','Assalamu\'alaikum Bapak/Ibu, ananda *{nama}* ({kelas}) pagi tadi tercatat hadir, namun sejak pukul *{jam} WIB* tercatat meninggalkan kelas/madrasah tanpa izin Guru Piket. Mohon Bapak/Ibu mengecek keberadaan ananda atau menghubungi pihak madrasah.','Pengingat KBM: jadwal mengajar Bapak/Ibu {nama} di Kelas {kelas} (Jam ke-{jam_ke}) telah berjalan {menit} menit dan belum tercatat check-in di kelas.','2026-11-26 11:25:01');
/*!40000 ALTER TABLE `wa_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wa_outbox`
--

DROP TABLE IF EXISTS `wa_outbox`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `wa_outbox` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tujuan` varchar(30) NOT NULL,
  `nama_penerima` varchar(120) DEFAULT NULL,
  `pesan` text NOT NULL,
  `jenis` varchar(40) NOT NULL DEFAULT 'umum',
  `id_siswa` int(11) DEFAULT NULL,
  `id_guru` int(11) DEFAULT NULL,
  `ref_id` bigint(20) unsigned DEFAULT NULL,
  `status` enum('antri','diproses','terkirim','gagal','dilewati_mode_off') NOT NULL DEFAULT 'antri',
  `mode_kirim` varchar(32) DEFAULT NULL,
  `percobaan` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `jadwal_kirim` datetime NOT NULL DEFAULT current_timestamp(),
  `terkirim_at` datetime DEFAULT NULL,
  `error` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `priority` tinyint(1) NOT NULL DEFAULT 2,
  PRIMARY KEY (`id`),
  KEY `idx_status_jadwal` (`status`,`jadwal_kirim`),
  KEY `idx_created` (`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=864 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wa_outbox`
--

LOCK TABLES `wa_outbox` WRITE;
/*!40000 ALTER TABLE `wa_outbox` DISABLE KEYS */;
INSERT INTO `wa_outbox` VALUES
(861,'628123456789','Demo Orang Tua','Demo Sekolah Impian: ringkasan presensi & KBM hari ini sudah siap.','demo',NULL,NULL,NULL,'antri',NULL,0,'2026-12-02 12:37:09',NULL,NULL,'2026-12-02 12:37:09',2),
(862,'6281','A','{Selamat pagi|Halo} orang tua','B18-A',NULL,NULL,NULL,'antri',NULL,0,'2026-12-02 12:37:09',NULL,NULL,'2026-12-02 12:37:09',2),
(863,'6282','B','Pesan SOS','B18-SOS',NULL,NULL,NULL,'antri',NULL,0,'2026-12-02 12:37:09',NULL,NULL,'2026-12-02 12:37:09',1);
/*!40000 ALTER TABLE `wa_outbox` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `web_posts`
--

DROP TABLE IF EXISTS `web_posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `web_posts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `category` varchar(80) DEFAULT 'Berita',
  `summary` text DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `cover_drive_url` varchar(500) DEFAULT NULL,
  `author_name` varchar(120) DEFAULT NULL,
  `seo_title` varchar(255) DEFAULT NULL,
  `seo_description` varchar(300) DEFAULT NULL,
  `seo_keywords` varchar(255) DEFAULT NULL,
  `views` int(11) DEFAULT 0,
  `is_published` tinyint(1) DEFAULT 1,
  `published_at` datetime DEFAULT current_timestamp(),
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_post_slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=90 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `web_posts`
--

LOCK TABLES `web_posts` WRITE;
/*!40000 ALTER TABLE `web_posts` DISABLE KEYS */;
/*!40000 ALTER TABLE `web_posts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `web_profile_config`
--

DROP TABLE IF EXISTS `web_profile_config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `web_profile_config` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `is_active` tinyint(1) DEFAULT 1,
  `site_title` varchar(255) DEFAULT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `about_text` text DEFAULT NULL,
  `sambutan_kepala` text DEFAULT NULL,
  `nama_kepala` varchar(150) DEFAULT NULL,
  `foto_kepala` varchar(500) DEFAULT NULL,
  `hero_badge` varchar(100) DEFAULT NULL,
  `hero_headline` varchar(255) DEFAULT NULL,
  `hero_subheadline` text DEFAULT NULL,
  `hero_cta_text` varchar(100) DEFAULT 'Daftar PPDB Online',
  `hero_cta_url` varchar(500) DEFAULT NULL,
  `video_profil_url` varchar(500) DEFAULT NULL,
  `gdrive_brochure_url` varchar(500) DEFAULT NULL,
  `banner_drive_urls` text DEFAULT NULL,
  `seo_keywords` text DEFAULT NULL,
  `seo_description` text DEFAULT NULL,
  `og_image_url` varchar(500) DEFAULT NULL,
  `primary_color` varchar(30) DEFAULT '#059669',
  `secondary_color` varchar(30) DEFAULT '#0f766e',
  `custom_domain` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `web_profile_config`
--

LOCK TABLES `web_profile_config` WRITE;
/*!40000 ALTER TABLE `web_profile_config` DISABLE KEYS */;
INSERT INTO `web_profile_config` VALUES
(1,1,'Portal Resmi Sekolah / Madrasah','Mewujudkan Generasi Unggul dan Berkarakter Mulia','Lembaga pendidikan yang berkomitmen mengintegrasikan ilmu pengetahuan umum dan nilai luhur budi pekerti.',NULL,NULL,NULL,'Penerimaan Peserta Didik Baru (PPDB)','Membuka Pintu Menuju Masa Depan Gemilang',NULL,'Informasi & Pendaftaran','#ppdb',NULL,NULL,NULL,NULL,NULL,NULL,'#059669','#0f766e',NULL,'2026-11-27 04:27:24','2026-11-27 04:27:24');
/*!40000 ALTER TABLE `web_profile_config` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `web_section_items`
--

DROP TABLE IF EXISTS `web_section_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `web_section_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `icon_class` varchar(80) DEFAULT 'fas fa-star',
  `media_url` varchar(500) DEFAULT NULL,
  `badge` varchar(80) DEFAULT NULL,
  `cta_text` varchar(100) DEFAULT NULL,
  `cta_url` varchar(500) DEFAULT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_sec_id` (`section_id`),
  CONSTRAINT `fk_web_items_sec` FOREIGN KEY (`section_id`) REFERENCES `web_sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `web_section_items`
--

LOCK TABLES `web_section_items` WRITE;
/*!40000 ALTER TABLE `web_section_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `web_section_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `web_sections`
--

DROP TABLE IF EXISTS `web_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `web_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `section_key` varchar(60) NOT NULL,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `badge` varchar(80) DEFAULT NULL,
  `section_type` enum('signature_program','dudi_partners','counter_stats','gallery_drive','curriculum_highlights','downloads','faq','custom_html') DEFAULT 'signature_program',
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_section_key` (`section_key`)
) ENGINE=InnoDB AUTO_INCREMENT=42 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `web_sections`
--

LOCK TABLES `web_sections` WRITE;
/*!40000 ALTER TABLE `web_sections` DISABLE KEYS */;
/*!40000 ALTER TABLE `web_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'nos_t_demo'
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
