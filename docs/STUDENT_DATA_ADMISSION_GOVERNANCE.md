# NOS Student Data Standards (EMIS 4.0 & Dapodik F-PD) & Admission Governance

**Terakhir diperbarui:** 2026-12-06  
**Status:** Implemented & Verified (`nos_t_demo`, `nos_staging`)

---

## 1. Prinsip Arsitektur

1. **Satu Master Data Peserta Didik Internal NOS:**  
   Seluruh data peserta didik resmi disimpan dalam model internal NOS:
   - `master_siswa` (identitas inti, akun, alamat, orang tua/wali — tetap kompatibel 100% dengan modul akademik, CBT, rapor, keuangan, presensi, dan portal siswa/orang tua).
   - `buku_induk` (arsip jangka panjang, riwayat pendidikan sebelumnya, status aktif/lulus/pindah/keluar).
   - `master_siswa_profil_standar` (tabel ekstensi 1:1 aditif untuk atribut standar EMIS 4.0 & Dapodik F-PD, traceability asal pendaftaran PPDB, serta `extra_attributes_json` untuk menjamin *zero data loss*).
2. **Dapodik & EMIS sebagai Profil Pemetaan (Adapter), bukan Skema Database:**  
   Dikelola terpusat pada `application/libraries/Student_standards_service.php`, digunakan bersama oleh:
   - `Master_smart_import_service.php` (Smart Import Dapodik / EMIS / Custom / Template NOS).
   - `Api_v1_master.php` (`siswaExport?standard=nos|dapodik|emis`, `siswaTemplate?standard=...`, `importTemplate?standard=...`, `standardsMatrix`, `siswaSave`, `smartImportRun`).
3. **Pemisahan Tegas Calon Pendaftar vs Peserta Didik Resmi:**  
   Dikelola oleh `application/libraries/Ppdb_governance_service.php` dan `application/controllers/Api_v1_ppdb.php`, dengan otorisasi dinamis `Ppdb_authorization.php`:
   - Pendaftaran PPDB (`ppdb_peserta`) **tidak pernah** membuat record di `master_siswa`.
   - Status seleksi `lulus` **tidak pernah** otomatis membuat record di `master_siswa`.
   - Promosi ke `master_siswa` hanya dapat terjadi jika:
     1. Status seleksi = `lulus`.
     2. Status pembayaran = `lunas` atau `gratis`.
     3. Persyaratan **Daftar Ulang** telah diverifikasi (`status_daftar_ulang = 'selesai'`).
     4. Tidak ada duplikasi identitas (NISN / NIK) pada `master_siswa`.
     5. Petugas memiliki izin `ppdb.matriculation.execute` (termasuk *dual approval* bila verifikator bayar dan pengesah seleksi adalah orang yang sama).
     6. Petugas memberikan konfirmasi eksplisit (`confirm_promotion = true`).
     7. Dieksekusi secara transaksional dengan penguncian baris (`SELECT ... FOR UPDATE`), menyalin seluruh data terverifikasi tanpa input ulang, serta mencatat `ppdb_promotion_history` dan `audit_logs`.

---

## 2. Siklus Hidup Penerimaan & Promosi (6 Tahap Visual)

```
[1. Calon Pendaftar] ──► [2. Sedang Diproses] ──► [3. Diterima (Lulus)]
  (ppdb_peserta baru)      (verifikasi berkas,       (status_kelulusan='lulus',
                            bayar, tes)               BELUM masuk master_siswa)
                                                             │
                                                             ▼
[6. Peserta Didik Resmi] ◄── [5. Siap Dikonversi] ◄── [4. Menunggu Daftar Ulang]
  (master_siswa +             (status_daftar_ulang     (lulus, menunggu verifikasi
   buku_induk +                ='selesai', lulus cek    daftar ulang petugas)
   profil_standar +            duplikasi, butuh
   kelas_siswa)                konfirmasi final)
```

---

## 3. Referensi Versi Standar

| Standar | Versi / Dokumen Referensi |
|---|---|
| **Dapodik Kemendikdasmen** | Formulir Peserta Didik (`F-PD`) — Direktorat Jenderal PAUD, Pendidikan Dasar dan Pendidikan Menengah (Dapodik 2024–2026). |
| **EMIS 4.0 Kemenag** | Standar Pendataan & Template Import/Export Peserta Didik EMIS 4.0 — Direktorat KSKK Madrasah, Ditjen Pendidikan Islam Kemenag RI. |

---

## 4. Mapping Matrix EMIS 4.0 & Dapodik F-PD ↔ NOS

*(Sumber kode otoritatif: `Student_standards_service::matrix()`, dapat diakses via `GET /api/v1/master/standards/matrix`)*

### 4.1 Data Pribadi & Kependudukan

| Atribut NOS | Tabel NOS | Atribut Dapodik (F-PD) | Atribut EMIS 4.0 | Tipe | Wajib Dapodik | Wajib EMIS | Validasi & Transformasi | Penanganan Tidak Berpasangan |
|---|---|---|---|---|---|---|---|---|
| `nama` | `master_siswa` | Nama Lengkap | Nama Lengkap | `varchar(150)` | Ya | Ya | `required\|max:150`, trim spasi | Wajib kedua standar |
| `jenis_kelamin` | `master_siswa` | Jenis Kelamin | Jenis Kelamin | `enum(L,P)` | Ya | Ya | Normalisasi `L`/`P` | Wajib kedua standar |
| `nisn` | `master_siswa` | NISN | NISN | `char(10)` | Tidak | Tidak | 10 digit angka (pad-left 0) | Opsional jika belum terbit |
| `nis` | `master_siswa` | NIS/Nomor Induk PD | NIS Lokal | `varchar(20)` | Ya | Ya | `max:20`, trim | Dapodik: NIPD/NIS; EMIS: NIS Lokal |
| `nik` | `master_siswa` | NIK/No. KITAS | NIK | `varchar(30)` | Ya | Ya | 16 digit WNI / KITAS WNA | WNA diisi KITAS |
| `no_kk` | `master_siswa_profil_standar` | No KK | No. Kartu Keluarga | `varchar(20)` | Ya | Ya | 16 digit (warning jika != 16) | Disimpan di tabel ekstensi standar |
| `tempat_lahir` | `master_siswa` | Tempat Lahir | Tempat Lahir | `varchar(100)` | Ya | Ya | `max:100` | Sesuai akta lahir |
| `tanggal_lahir` | `master_siswa` | Tanggal Lahir | Tanggal Lahir | `date` | Ya | Ya | ISO `YYYY-MM-DD` (import terima `dd/mm/yyyy` & serial Excel) | Sama di kedua standar |
| `no_akta_lahir` | `master_siswa_profil_standar` | No Registrasi Akta Lahir | No. Akta Kelahiran | `varchar(60)` | Tidak | Tidak | `max:60` | F-PD #8 & EMIS |
| `agama` | `master_siswa` | Agama & Kepercayaan | Agama | `varchar(40)` | Ya | Ya | Codebook 01–07, 99 | EMIS default Islam, NOS dukung semua agama resmi |
| `warga_negara` | `master_siswa` | Kewarganegaraan | Kewarganegaraan | `varchar(20)` | Ya | Ya | `WNI`/`WNA` (`Indonesia` → `WNI` saat export) | Default `Indonesia`/`WNI` |
| `kewarganegaraan_negara` | `master_siswa_profil_standar` | Nama Negara (WNA) | Negara Asal (WNA) | `varchar(60)` | Tidak | Tidak | Diisi hanya jika WNA | F-PD #10 |
| `kebutuhan_khusus` | `master_siswa_profil_standar` | Berkebutuhan Khusus | Kebutuhan Khusus / Disabilitas | `varchar(120)` | Tidak | Tidak | Kode F-PD #11 (01–18, multi) | Sama kedua standar |
| `anak_ke` | `master_siswa` | Anak keberapa | Anak Ke- | `int` | Tidak | Tidak | Bilangan bulat >= 1 | F-PD #23 & EMIS |
| `jml_saudara_kandung` | `buku_induk` | Jumlah Saudara Kandung | Jumlah Saudara | `int` | Tidak | Tidak | Bilangan bulat >= 0 | F-PD Periodik #7 |
| `hobi` | `master_siswa_profil_standar` | *(tidak ada)* | Hobi | `varchar(100)` | Tidak | Tidak | `max:100` | EMIS-only (diabaikan saat export Dapodik) |
| `cita_cita` | `master_siswa_profil_standar` | *(tidak ada)* | Cita-cita | `varchar(100)` | Tidak | Tidak | `max:100` | EMIS-only |
| `yang_membiayai` | `master_siswa_profil_standar` | *(tidak ada)* | Yang Membiayai Sekolah | `varchar(60)` | Tidak | Tidak | `max:60` | EMIS-only |

### 4.2 Alamat, Geografis, Kontak & Kesejahteraan

| Atribut NOS | Tabel NOS | Atribut Dapodik (F-PD) | Atribut EMIS 4.0 | Tipe | Wajib Dapodik | Wajib EMIS | Validasi & Transformasi |
|---|---|---|---|---|---|---|---|
| `alamat`, `rt`, `rw` | `master_siswa` | Alamat Jalan, RT, RW | Alamat Lengkap, RT, RW | `text`, `varchar(5)` | Ya (alamat) | Ya (alamat) | Trim spasi |
| `dusun` | `master_siswa_profil_standar` | Nama Dusun | Dusun | `varchar(100)` | Tidak | Tidak | `max:100` |
| `kelurahan`, `kecamatan`, `kabupaten`, `provinsi`, `kode_pos` | `master_siswa` | Nama Kelurahan/Desa, Kecamatan, Kabupaten/Kota, Provinsi, Kode Pos | Desa/Kelurahan, Kecamatan, Kabupaten/Kota, Provinsi, Kode Pos | `varchar(100)`, `int` | Ya (kel/kec) | Ya (semua wilayah) | Kode pos 5 digit |
| `lintang`, `bujur` | `master_siswa_profil_standar` | Lintang, Bujur | Lintang (Latitude), Bujur (Longitude) | `decimal(11,7)` | Tidak | Tidak | Lat `-90..90`, Lng `-180..180` |
| `jenis_tinggal` | `master_siswa_profil_standar` | Tempat Tinggal | Status Tempat Tinggal | `varchar(40)` | Tidak | Tidak | Codebook 01–06, 99 |
| `moda_transportasi` | `master_siswa_profil_standar` | Moda Transportasi | Transportasi ke Madrasah | `varchar(60)` | Tidak | Tidak | Codebook 01–08, 99 |
| `telepon_rumah`, `hp`, `email` | `profil_standar` / `master_siswa` | Nomor Telepon Rumah, Nomor HP, Email | Telepon Rumah, No. HP Siswa, Email | `varchar` | Tidak | Tidak | Normalisasi `62` → `0`, validasi email |
| `kip_status`, `kip_terima_fisik`, `no_kip`, `nama_kip` | `master_siswa_profil_standar` | Penerima KIP, Terima Fisik KIP, Nomor KIP, Nama di KIP | Status KIP, *(n/a)*, No. KIP, Nama di KIP | `tinyint(1)` / `varchar` | Tidak | Tidak | Boolean `Ya`/`Tidak` |
| `penerima_kps_pkh`, `no_kps_pkh`, `no_kks`, `layak_pip`, `alasan_pip`, `alasan_tolak_pip` | `master_siswa_profil_standar` | Penerima KPS/PKH, No. KPS/PKH, Nomor KKS, Layak PIP, Alasan Layak PIP, Alasan Menolak PIP | Status PKH, No. PKH, No. KKS, Status PIP, *(n/a)*, *(n/a)* | `tinyint(1)` / `varchar` | Tidak | Tidak | Boolean `Ya`/`Tidak` |

### 4.3 Data Orang Tua, Wali, Periodik, Registrasi & Keluar

| Kelompok | Atribut NOS | Tabel NOS | Dapodik (F-PD) | EMIS 4.0 |
|---|---|---|---|---|
| **Ayah** | `nama_ayah`, `nik_ayah`, `tgl_lahir_ayah`, `pendidikan_ayah`, `pekerjaan_ayah`, `penghasilan_ayah`, `kebutuhan_khusus_ayah`, `hidup_meninggal_ayah`, `nohp_ayah` | `master_siswa`, `buku_induk`, `profil_standar` | F-PD #27–#33 (Tahun lahir 4 digit saat export Dapodik) | Data Ayah Kandung EMIS 4.0 |
| **Ibu** | `nama_ibu`, `nik_ibu`, `tgl_lahir_ibu`, `pendidikan_ibu`, `pekerjaan_ibu`, `penghasilan_ibu`, `kebutuhan_khusus_ibu`, `hidup_meninggal_ibu`, `nohp_ibu` | `master_siswa`, `buku_induk`, `profil_standar` | F-PD #34–#40 (Nama Ibu wajib VervalPD) | Data Ibu Kandung EMIS 4.0 |
| **Wali** | `nama_wali`, `nik_wali`, `tgl_lahir_wali`, `pendidikan_wali`, `pekerjaan_wali`, `penghasilan_wali`, `nohp_wali` | `master_siswa`, `buku_induk`, `profil_standar` | F-PD #41–#46 | Data Wali EMIS 4.0 |
| **Periodik** | `tinggi_badan`, `berat_badan`, `lingkar_kepala`, `jarak_km`, `waktu_tempuh_jam`, `waktu_tempuh_menit` | `master_siswa_profil_standar` | Data Periodik #1–#6 | Data Periodik EMIS 4.0 (`lingkar_kepala` Dapodik-only) |
| **Registrasi** | `rombel`, `jenis_pendaftaran`, `tanggal_masuk_sekolah`, `sekolah_asal`, `npsn_sekolah_asal`, `jenis_sekolah_asal`, `status_sekolah_asal`, `no_peserta_un`, `no_ijazah_sebelumnya`, `no_skhun`, `kompetensi_keahlian` | `kelas_siswa`, `master_siswa`, `buku_induk`, `profil_standar` | Registrasi PD #1–#8 | Aktivitas & Sekolah Asal EMIS 4.0 |
| **Keluar** | `alasan_keluar`, `tanggal_keluar`, `keterangan_keluar` | `master_siswa_profil_standar` | Pendaftaran Keluar #1–#3 | Mutasi Keluar EMIS 4.0 |
| **Ekstra / Unmapped** | `extra_attributes_json` | `master_siswa_profil_standar` | Semua kolom tambahan file import yang belum dipetakan | Semua kolom tambahan file import (zero data loss) |

---

## 5. Endpoint REST API Baru

| Method & Endpoint | Izin | Fungsi |
|---|---|---|
| `GET /api/v1/master/standards/matrix` | `master.view_sensitive` | Mengembalikan matriks pemetaan EMIS & Dapodik beserta codebook. |
| `GET /api/v1/master/siswa/export?standard=nos\|dapodik\|emis&format=xlsx\|csv` | `master.view_sensitive` | Export Master Siswa ke format NOS, Dapodik F-PD, atau EMIS 4.0. |
| `GET /api/v1/master/siswa/template?standard=nos\|dapodik\|emis&format=xlsx\|csv` | `master.view_sensitive` | Download template import sesuai standar. |
| `GET /api/v1/ppdb/applicants` | `Ppdb_authorization` (entry perms) | Daftar pendaftar dengan 6 tahap tata kelola & ringkasan jumlah. |
| `GET /api/v1/ppdb/applicants/detail?id=...` | `ppdb.applicant.view_pii` | Detail pendaftar, berkas, hasil cek duplikasi, dan riwayat promosi. |
| `POST /api/v1/ppdb/payment/verify` | `ppdb.payment.verify` | Verifikasi pembayaran pendaftaran. |
| `POST /api/v1/ppdb/document/verify` | `ppdb.document.verify` | Verifikasi berkas pendaftar. |
| `POST /api/v1/ppdb/selection/decide` | `ppdb.selection.approve` | Keputusan seleksi (`lulus`/`cadangan`/`tidak_lulus`) — tidak membuat `master_siswa`. |
| `POST /api/v1/ppdb/daftar-ulang/verify` | `ppdb.document.verify` / `ppdb.matriculation.execute` | Verifikasi daftar ulang (`selesai`) sebelum promosi diizinkan. |
| `GET /api/v1/ppdb/promotion/preview?peserta_id=...` | `ppdb.matriculation.execute` | Pratinjau data terverifikasi, checklist kelayakan, dan cek duplikasi NISN/NIK/Nama+TTL. |
| `POST /api/v1/ppdb/promotion/execute` | `ppdb.matriculation.execute` (+ dual approval bila perlu) | Promosi transaksional (`SELECT ... FOR UPDATE`) dengan konfirmasi eksplisit. |

---

## 6. Migrasi Per Tenant

```bash
# Dry-run terlebih dahulu
php scripts/migrate_student_governance.php --db=nos_t_demo

# Terapkan secara idempoten & non-destruktif
php scripts/migrate_student_governance.php --db=nos_t_demo --apply
```
