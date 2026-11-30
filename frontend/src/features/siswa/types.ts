export interface StudentProfile {
  id_siswa: number; nis: string; nisn: string; nama: string; jenis_kelamin: string | null
  foto_url: string | null; id_kelas: number | null; nama_kelas: string | null; kode_kelas: string | null
}
export interface StudentPeriod { id_tp: number; tahun: string | null; id_smt: number; semester: string | null }
export interface ScheduleItem { id_jadwal: number; id_hari: number; jam_ke: number; id_mapel: number; nama_mapel: string; kode: string | null }
export interface MaterialItem {
  id_kjm: string; id_materi: number; id_mapel: number; jenis: number; jadwal_materi: string
  judul_materi: string; kode_materi: string | null; nama_mapel: string; nama_guru: string | null
  id_log: string | null; log_time: string | null; finish_time: string | null; nilai: string | null; catatan: string | null
}
export interface MaterialDetail {
  assignment: MaterialItem
  materi: { id_materi: number; judul_materi: string; isi_materi: string; file_url: string | null; link_file: string | null; youtube: string | null }
  log: { id_log: string; log_time: string } | null
}
export interface AttendanceData {
  hari_ini: Record<string, unknown> | null
  ringkasan_bulan_ini: { tepat_waktu: number; terlambat: number; izin: number; alfa: number }
  gerbang: Array<Record<string, unknown>>
  kbm: Array<Record<string, unknown>>
}
export interface StudentExamSchedule {
  id_jadwal: number; bank_kode: string; bank_nama: string; nama_mapel: string; nama_jenis: string
  tgl_mulai: string; tgl_selesai: string; durasi_menit: number; token_wajib: boolean
  exam_browser_required: boolean; hasil_tampil: boolean; status: 'belum_mulai' | 'mengerjakan' | 'selesai'
  mulai: string | null; selesai: string | null; proktor_locked: boolean; total_nilai: number | null
}
export type ExamAnswer = string | string[] | Record<string, string>
export interface ExamQuestion {
  id_soal_siswa: string; id_soal: number; jenis_soal: number; no_soal_alias: number
  soal: string; opsi: Record<string, string>; jawaban_siswa: ExamAnswer | null; file_url: string | null; tipe_file: string | null
}
export interface ExamPackage {
  id_jadwal: number; id_siswa: number; status: string; mulai: string; server_time: string; remaining_seconds: number
  exam_browser_required: boolean; items: ExamQuestion[]
}
export interface ExamBrowserProof { exam_browser_proof: string; exam_browser_ts: string; exam_browser_nonce: string }
declare global {
  interface Window {
    NOSExamBrowser?: { getLaunchProof: (scheduleId: number) => Promise<ExamBrowserProof> }
  }
}
export interface ExamResult {
  id_jadwal: number; bank_kode: string; nama_mapel: string; tgl_mulai: string; hasil_tampil: boolean; dikoreksi: boolean
  pg_benar: number | null; pg_nilai: number | null; kompleks_nilai: number | null; jodohkan_nilai: number | null
  isian_nilai: number | null; essai_nilai: number | null; total_nilai: number | null
}
export interface StudentDashboard {
  profile: StudentProfile; period: StudentPeriod; jadwal_hari_ini: ScheduleItem[]
  pengumuman: Array<{ id_post: number; text: string; tanggal: string; first_name: string | null; last_name: string | null }>
  tugas_aktif: MaterialItem[]; kehadiran: AttendanceData; ujian: StudentExamSchedule[]
}
export interface StudentNotes { wali: Array<Record<string, unknown>>; mapel: Array<Record<string, unknown>> }
export interface StudentPortfolio { proyek: Array<Record<string, unknown>>; prestasi: Array<Record<string, unknown>>; pinjaman: Array<Record<string, unknown>> }
