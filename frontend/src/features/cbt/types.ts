export interface CbtPeriod { id_tp: number; tahun: string | null; id_smt: number; semester: string | null }
export interface CbtOverview {
  period: CbtPeriod
  stats: { total_bank: number; total_soal: number; jadwal_aktif: number; token_aktif: string; token_updated: string | null; token_visible: boolean }
  bank_list: Array<Record<string, unknown> & { id_bank: number; bank_kode: string; bank_nama: string; status: number }>
  jadwal_list: CbtSchedule[]
  can_manage: boolean
  can_teach: boolean
  can_proktor: boolean
}
export interface CbtOptions {
  period: CbtPeriod
  mapel: Array<{ id_mapel: number; nama_mapel: string; kode: string }>
  kelas: Array<{ id_kelas: number; nama_kelas: string; kode_kelas: string }>
  guru: Array<{ id_guru: number; nama_guru: string }>
  jenis: CbtJenis[]
  ruang: CbtRuang[]
  sesi: CbtSesi[]
}
export interface CbtJenis { id_jenis: number; nama_jenis: string; kode_jenis: string }
export interface CbtRuang { id_ruang: number; nama_ruang: string; kode_ruang: string }
export interface CbtSesi { id_sesi: number; nama_sesi: string; kode_sesi: string; waktu_mulai: string; waktu_akhir: string; aktif: number }
export interface CbtParticipant {
  id_siswa: number; nis: string; nama: string; id_kelas: number | null; nama_kelas: string | null
  nomor_peserta: string | null; ruang_id: number | null; sesi_id: number | null; nama_ruang: string | null; nama_sesi: string | null
}
export interface CbtProctor {
  id_pengawas: string; id_jadwal: string; id_guru: string; id_ruang: string; id_sesi: string
  nama_guru: string | null; nama_ruang: string | null; nama_sesi: string | null
}
export interface CbtTpOption {
  id: number
  id_mapel: number
  tingkat: string
  fase: string
  kode_tp: string
  deskripsi_tp: string
  kktp_nilai: number
  judul_atp?: string | null
}
export interface CbtBank {
  id_bank: number; bank_kode: string; bank_nama: string; bank_level: string; bank_mapel_id: number; bank_guru_id: number | null
  id_rm_tp?: number | null; kode_tp?: string | null; deskripsi_tp?: string | null
  bank_kelas: string; class_ids: number[]; class_names: string[]; nama_mapel: string | null; nama_guru: string | null
  opsi: number; status: number; status_soal: number; kkm: number; deskripsi: string | null
  jml_soal: number; jml_kompleks: number; jml_jodohkan: number; jml_isian: number; jml_esai: number
  tampil_pg: number; tampil_kompleks: number; tampil_jodohkan: number; tampil_isian: number; tampil_esai: number
  bobot_pg: number; bobot_kompleks: number; bobot_jodohkan: number; bobot_isian: number; bobot_esai: number
}
export interface CbtQuestion {
  id_soal: number; bank_id: number; jenis: number; nomor_soal: number; soal: string; jawaban: string
  opsi_a: string; opsi_b: string; opsi_c: string; opsi_d: string; opsi_e: string
  file: string | null; tipe_file: string | null; deskripsi: string; kesulitan: number; tampilkan: number
}
export interface CbtSchedule {
  id_jadwal: number; id_tp: number | string; id_smt: number | string; id_bank: number; id_jenis: number
  tgl_mulai: string; tgl_selesai: string; durasi_ujian: number; status: number; acak_soal: number; acak_opsi: number
  hasil_tampil: number; token: number; ulang: number; reset_login: number; rekap: number; jam_ke: number; jarak: number; exam_browser_required: number
  bank_kode: string | null; bank_nama: string | null; bank_guru_id: number | null; nama_mapel: string | null; nama_jenis: string | null
}
export interface CbtPackageProgress {
  total_peserta: number; expected_per_peserta: number; prepared: number; remaining: number; persen: number
  processed?: number; created?: number; skipped_aktif?: number; next_offset?: number
}
export type CbtLiveState = 'belum_mulai' | 'mengerjakan' | 'selesai' | 'pelanggaran'
export interface CbtLiveRow {
  id_siswa: number; nis: string; nama_siswa: string; nama_kelas: string | null; nomor_peserta: string | null
  ruang_id: number | null; nama_ruang: string | null; sesi_id: number | null; nama_sesi: string | null
  status: CbtLiveState; mulai: string | null; selesai: string | null; lama_ujian: string | null; tambahan_waktu_menit: number; proktor_locked: boolean
  paket_total: number; terjawab: number; skor: number | null
}
export interface CbtParticipantItem {
  id_soal_siswa: string; id_soal: number; jenis_soal: number; no_soal_alias: number; nomor_soal: number
  soal: string; opsi_a: string; opsi_b: string; opsi_c: string; opsi_d: string; opsi_e: string
  jawaban_siswa: string | null; jawaban_benar?: string | null; point_soal: string; nilai_koreksi: string; nilai_otomatis: number
  file: string | null
}
export interface CbtResultRow {
  id_nilai: number; id_siswa: number; nama_siswa: string | null; nis: string | null; nama_kelas: string | null; nomor_peserta: string | null
  pg_benar: number; pg_nilai: string; kompleks_nilai: string; jodohkan_nilai: string; isian_nilai: string; essai_nilai: string
  dikoreksi: number; total_nilai: number; mulai: string | null; selesai: string | null; lama_ujian: string | null
}
export interface CbtAnalysisItem {
  id_soal: number; nomor_soal: number; jenis: number; soal: string; max_point: number; count: number
  tingkat_kesukaran: number; daya_pembeda: number; distribusi: Array<{ jawaban: string; jumlah: number }>
}
export interface CbtPrintData {
  type: 'kartu' | 'absen' | 'berita' | 'pengawas'; jadwal: CbtSchedule; bank: CbtBank
  items: Array<Record<string, unknown> & { id_siswa?: number; nama_siswa?: string; nis?: string; nama_kelas?: string; nomor_peserta?: string; nama_ruang?: string; nama_sesi?: string; nama_guru?: string }>
  kop: Record<string, Record<string, string>>
}
export const CBT_QUESTION_TYPES = [
  { value: 1, label: 'Pilihan Ganda' },
  { value: 2, label: 'PG Kompleks' },
  { value: 3, label: 'Menjodohkan' },
  { value: 4, label: 'Isian Singkat' },
  { value: 5, label: 'Esai' },
] as const
