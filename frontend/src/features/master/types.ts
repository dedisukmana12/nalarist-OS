export interface MasterStats {
  total_siswa: number
  total_guru: number
  total_kelas: number
  total_mapel: number
  kelas_options: Array<{ id_kelas: number; nama_kelas: string; kode_kelas: string; level_id: number }>
  period: { id_tp: number; tahun: string | null; id_smt: number; semester: string | null }
}

export interface AcademicRefs {
  period: MasterStats['period']
  tp: Array<{ id_tp: number; tahun: string; active: number }>
  smt: Array<{ id_smt: number; smt: string; nama_smt: string; active: number }>
  levels: Array<{ id_level: number; level: string }>
  jurusan: Array<{ id_jurusan: number; nama_jurusan: string; kode_jurusan: string | null }>
  ekstra: Array<{ id_ekstra: number; nama_ekstra: string; kode_ekstra: string }>
  guru_options: Array<{ id_guru: number; nama_guru: string; kode_guru: string | null }>
}

export interface Paginated<T> { items: T[] }
export interface BaseRecord { id: number }
export interface PeriodTp { id_tp: number; tahun: string; active: number }
export interface PeriodSmt { id_smt: number; smt: string; nama_smt: string; active: number }
export interface JurusanRow { id_jurusan: number; nama_jurusan: string; kode_jurusan: string | null; mapel_peminatan: string | null; status: number; deletable: number }
export interface MapelRow { id_mapel: number; nama_mapel: string; kode: string | null; kelompok: string; bobot_p: number; bobot_k: number; jenjang: number; status: number; deletable: number; urutan_tampil: number | null }
export interface EkstraRow { id_ekstra: number; nama_ekstra: string; kode_ekstra: string }
export interface KelasRow { id_kelas: number; nama_kelas: string; kode_kelas: string | null; level_id: number; jurusan_id: number; guru_id: number; id_tp: number; id_smt: number; tahun: string | null; nama_smt: string | null; nama_wali: string | null; nama_jurusan: string | null; total_siswa: number; max_capacity?: number; over_capacity?: boolean }
export interface ClassMember { id_kelas_siswa: number; id_siswa: number; nis: string; nisn: string; nama: string }
export interface StudentOption { id_siswa: number; nis: string; nama: string }

export interface GuruRow {
  id_guru: number; nip: string; nuptk: string | null; nama_guru: string; kode_guru: string | null
  username: string | null; email: string | null; no_hp: string | null; jenis_kelamin: string | null
  status_pegawai: string | null; status_aktif: string | null; foto: string | null
  jabatan_ids: number[]; jabatan_labels: string[]
}
export interface JabatanRow {
  id_jabatan_guru: string; id_guru: number; id_jabatan: number; id_kelas: number
  mapel_kelas: string | null; ekstra_kelas: string | null; id_tp: number; id_smt: number
}
export interface GuruDetail extends Omit<GuruRow, 'jabatan_ids' | 'jabatan_labels'> {
  id_user: number | null; nip: string; nama_guru: string; username: string | null; email: string | null
  no_hp: string | null; tempat_lahir: string | null; tgl_lahir: string | null; jenis_kelamin: string | null
  agama: string | null; alamat_jalan: string | null; rt_rw: string | null; kelurahan: string | null
  kecamatan: string | null; kabupaten: string | null; provinsi: string | null; kode_pos: number | null
  no_ktp: string | null; dusun: string | null; kewarganegaraan: string | null; jenis_ptk: string | null
  tgs_tambahan: string | null; tmt: string | null; keahlian_isyarat: string | null; npwp: string | null
  status_pegawai: string | null; status_aktif: string | null; status_nikah: string | null; nuptk: string | null
  kode_guru: string | null; foto: string | null; jabatan: JabatanRow[]
  jabatan_options: Record<string, string>
}

export interface SiswaRow {
  id_siswa: number; nis: string; nisn: string; nama: string; jenis_kelamin: string | null
  username: string; hp: string | null; tahun_masuk: string | null; foto: string | null
  id_kelas: number; nama_kelas: string | null; status: number
  identity_verified?: number; identity_note?: string | null
}
export interface SiswaDetail {
  id_siswa: number; nisn: string; nis: string; nama: string; username: string; jenis_kelamin: string | null
  kelas_awal: number; tahun_masuk: string | null; sekolah_asal: string | null; tempat_lahir: string | null
  tanggal_lahir: string | null; agama: string | null; hp: string | null; email: string | null; foto: string | null
  anak_ke: number | null; status_keluarga: string | null; alamat: string | null; rt: string | null; rw: string | null
  kelurahan: string | null; kecamatan: string | null; kabupaten: string | null; provinsi: string | null; kode_pos: number | null
  nama_ayah: string | null; tgl_lahir_ayah: string | null; pendidikan_ayah: string | null; pekerjaan_ayah: string | null
  nohp_ayah: string | null; alamat_ayah: string | null; nama_ibu: string | null; tgl_lahir_ibu: string | null
  pendidikan_ibu: string | null; pekerjaan_ibu: string | null; nohp_ibu: string | null; alamat_ibu: string | null
  nama_wali: string | null; tgl_lahir_wali: string | null; pendidikan_wali: string | null; pekerjaan_wali: string | null
  nohp_wali: string | null; alamat_wali: string | null; nik: string; warga_negara: string
  buku_induk: Record<string, unknown> | null
  profil_standar?: Record<string, unknown> | null
}

export interface BukuIndukRow {
  id_siswa: number; nis: string; nisn: string; nama: string; tahun_masuk: string | null; status: number
  tahun_lulus: number | null; no_ijazah: string | null; kelas_akhir: string | null; lanjut_ke: string | null
  pindah_ke: string | null; catatan_penting: string | null
}
export interface BukuIndukList extends Paginated<BukuIndukRow> { angkatan_options: Array<{ value: string }> }
export interface ImportReport {
  dry_run: boolean; total_rows: number; valid_count: number; invalid_count: number
  created: number; updated: number
  errors: Array<{ row: number; nis: string; nama: string; messages: Record<string, string[]> }>
  processed: Array<{ row: number; id_siswa: number; nama: string; action: 'created' | 'updated' }>
}

export const studentStatusLabels: Record<number, string> = { 1: 'Aktif', 2: 'Lulus', 3: 'Pindah', 4: 'Keluar' }
export const positionLabels: Record<number, string> = { 1: 'Kepala Sekolah', 2: 'Wakil Kepala Sekolah', 3: 'Guru BK', 4: 'Wali Kelas', 5: 'Guru Mata Pelajaran', 6: 'Kepala TU' }
