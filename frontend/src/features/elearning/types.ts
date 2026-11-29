export interface ClassOption {
  id_kelas: number
  nama_kelas: string
  kode_kelas?: string | null
  level_id?: number
}

export interface MapelOption {
  id_mapel: number
  nama_mapel: string
  kode?: string | null
}

export interface GuruOption {
  id_guru: number
  nama_guru: string
}

export interface ActivePeriod {
  id_tp: number
  id_smt: number
  tahun: string | null
  semester: string | null
}

export interface Assignment {
  id_guru: number
  nama_guru: string
  id_mapel: number
  id_kelas: number
}

export interface JadwalConfig {
  hari_aktif: string
  jam_masuk: string
  durasi_mapel_menit: number
  jml_jam_hari: number
  jml_jam_jumat: number
  istirahat_slots: string | null
}

export interface JadwalRule {
  id: number
  id_tp: number
  id_smt: number
  id_guru: number | null
  nama_guru: string | null
  rule_type: 'guru_hari_off' | 'guru_max_jam_hari' | 'mapel_jam_pagi' | 'locked_slot' | 'khusus_ruang'
  target_value: string
  keterangan: string | null
}

export interface GuruAvailability {
  id: number
  id_guru: number
  nama_guru: string
  id_hari: number
  jam_ke: number | null
  status: 'bersedia' | 'tidak_bisa'
  alasan: string | null
}

export interface ScheduleRow {
  id_jadwal: number
  id_tp: number
  id_smt: number
  id_kelas: number
  nama_kelas: string | null
  id_hari: number
  jam_ke: number
  id_mapel: number
  nama_mapel: string | null
  kode_mapel: string | null
  id_guru: number
  nama_guru: string | null
}

export interface KbmConfigRow {
  id_kbm: number
  id_tp: number
  id_smt: number
  id_kelas: number
  kbm_jam_pel: number
  kbm_jam_mulai: string
  kbm_jml_mapel_hari: number
  istirahat: Array<{ ist: number; dur: number }>
}

export interface BobotRow extends MapelOption {
  beban_jp: number
  alokasi_blok: string
}

export interface JadwalOverview {
  period: ActivePeriod
  can_manage: boolean
  guru_id: number
  classes: ClassOption[]
  config: JadwalConfig
  schedules: ScheduleRow[]
  rules: JadwalRule[]
  bobot: BobotRow[]
  guru: GuruOption[]
  conflicts: { total_conflicts: number; conflicts: Array<Record<string, unknown>> }
}

export interface GeneratorPreview {
  status: boolean
  rows: Array<ScheduleRow & { ruang: string }>
  unassigned: Array<Record<string, unknown>>
  total_generated: number
  total_classes: number
  class_ids: number[]
  config: { hari_aktif: number[]; max_jam_hari: number; jml_jam_jumat: number }
}

export interface ElearningOverview {
  period: ActivePeriod
  classes: ClassOption[]
  mapels: MapelOption[]
  assignments: Assignment[]
  can_manage: boolean
  guru_id: number
  stats: { total_materi: number; total_tugas: number }
}

export interface MaterialSchedule {
  id_kelas: number
  jadwal_materi: string
  id_kjm: string
}

export interface MaterialRow {
  id_materi: number
  kode_materi: string
  id_guru: number
  id_mapel: number
  judul_materi: string
  file: string | null
  link_file: string | null
  tgl_mulai: string | null
  status: number
  jenis: number
  youtube: string | null
  nama_mapel: string | null
  nama_guru: string | null
  kelas_list: MaterialSchedule[]
}

export interface MaterialDetail extends MaterialRow {
  isi_materi: string
  materi_kelas: string
  class_ids: number[]
  schedules: Array<MaterialSchedule & { id_tp: number; id_smt: number; id_mapel: number; jenis: number }>
}

export interface SubmissionRow {
  id_log: string
  id_siswa: number
  log_time: string
  finish_time: string | null
  log_type: number
  nilai: string | null
  catatan: string | null
  file: string | null
  nama: string
  nis: string
}

export interface StudentOption {
  id_siswa: number
  nama: string
  nis: string
}

export interface SubmissionData {
  items: SubmissionRow[]
  students: StudentOption[]
  active_student_ids: number[]
  materi: MaterialRow
}

export interface DailyGradeRow {
  id_nilai_harian: number
  id_siswa: number
  id_mapel: number
  id_kelas: number
  id_tp: number
  id_smt: number
  p1: string | null
  p2: string | null
  p3: string | null
  p4: string | null
  p5: string | null
  p6: string | null
  p7: string | null
  p8: string | null
  p_rata_rata: string | null
  p_predikat: string | null
  k1: string | null
  k2: string | null
  k3: string | null
  k4: string | null
  k5: string | null
  k6: string | null
  k7: string | null
  k8: string | null
  k_rata_rata: string | null
  k_predikat: string | null
  jml: number
  nama: string
  nis: string
  nama_kelas: string
  nama_mapel: string
}

export interface RecapAttendance {
  id_siswa: number
  nama: string
  nis: string
  nama_kelas: string
  total_aktivitas: number
  tugas_selesai: number
  rata_nilai: number | null
  aktivitas_terakhir: string
}

export interface RecapData {
  tanggal_mulai: string
  tanggal_selesai: string
  attendance: RecapAttendance[]
  grades: DailyGradeRow[]
}

export interface NoteRow {
  id_catatan: number
  id_tp: number
  id_smt: number
  type: number
  id_siswa: number | null
  id_mapel: number | null
  id_kelas: number
  id_guru: number | null
  level: string
  tgl: string
  text: string
  nama_siswa: string | null
  nis: string | null
  nama_kelas: string
  nama_mapel: string | null
}
