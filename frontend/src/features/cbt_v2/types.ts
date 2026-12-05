/**
 * CBT V2 TypeScript Types
 * Generated from API Contracts v1.0.0
 * @see docs/cbt_v2/API_CONTRACTS.md
 */

// ============================================================================
// Enums & Constants
// ============================================================================

export const KURIKULUM = {
  MERDEKA: 'MERDEKA',
  // K13 deprecated - tidak didukung
} as const
export type Kurikulum = typeof KURIKULUM[keyof typeof KURIKULUM]

export const PENDEKATAN_PEMBELAJARAN = {
  STANDAR: 'standar',           // Sekolah umum
  DEEP_LEARNING: 'deep_learning', // Dinas (pembelajaran mendalam)
  CINTA: 'cinta',               // Madrasah (berbasis kasih sayang)
} as const
export type PendekatanPembelajaran = typeof PENDEKATAN_PEMBELAJARAN[keyof typeof PENDEKATAN_PEMBELAJARAN]

export const INSTITUSI_TYPE = {
  SEKOLAH_UMUM: 'sekolah_umum',  // SD, SMP, SMA, SMK
  DINAS: 'dinas',                 // Sekolah dinas
  MADRASAH: 'madrasah',           // MI, MTs, MA
} as const
export type InstitusiType = typeof INSTITUSI_TYPE[keyof typeof INSTITUSI_TYPE]

export const TINGKAT_KEDALAMAN = {
  SURFACE: 'surface',       // Mengingat fakta
  DEEP: 'deep',             // Memahami konsep
  TRANSFER: 'transfer',     // Aplikasi konteks baru
} as const
export type TingkatKedalaman = typeof TINGKAT_KEDALAMAN[keyof typeof TINGKAT_KEDALAMAN]

export const DIMENSI_CINTA = {
  ILAHI: 'ilahi',                 // Cinta kepada Allah
  RASUL: 'rasul',                 // Cinta kepada Rasul
  SESAMA: 'sesama',               // Cinta kepada sesama
  ILMU: 'ilmu',                   // Cinta kepada ilmu
  LINGKUNGAN: 'lingkungan',       // Cinta kepada lingkungan
} as const
export type DimensiCinta = typeof DIMENSI_CINTA[keyof typeof DIMENSI_CINTA]

export const AKHLAK = {
  JUJUR: 'jujur',
  AMANAH: 'amanah',
  ISTIQOMAH: 'istiqomah',
  IHSAN: 'ihsan',
} as const
export type Akhlak = typeof AKHLAK[keyof typeof AKHLAK]

export const JENJANG = {
  SD: 'SD',
  SMP: 'SMP',
  SMA: 'SMA',
  SMK: 'SMK',
} as const
export type Jenjang = typeof JENJANG[keyof typeof JENJANG]

export const FASE = {
  A: 'A', // SD kelas 1-2
  B: 'B', // SD kelas 3-4
  C: 'C', // SD kelas 5-6
  D: 'D', // SMP kelas 7-9
  E: 'E', // SMA kelas 10
  F: 'F', // SMA kelas 11-12
} as const
export type Fase = typeof FASE[keyof typeof FASE]

export const QUESTION_TYPE = {
  PILIHAN_GANDA: 'pilihan_ganda',
  ESSAY: 'essay',
  MENJODOHKAN: 'menjodohkan',
  BENAR_SALAH: 'benar_salah',
} as const
export type QuestionType = typeof QUESTION_TYPE[keyof typeof QUESTION_TYPE]

export const TINGKAT_KESULITAN = {
  MUDAH: 'mudah',
  SEDANG: 'sedang',
  SULIT: 'sulit',
} as const
export type TingkatKesulitan = typeof TINGKAT_KESULITAN[keyof typeof TINGKAT_KESULITAN]

export const ASESMEN_TYPE = {
  FORMATIF: 'formatif',
  SUMATIF: 'sumatif',
  DIAGNOSTIK: 'diagnostik',
} as const
export type AsesmenType = typeof ASESMEN_TYPE[keyof typeof ASESMEN_TYPE]

export const KRITERIA_MERDEKA = {
  BB: 'BB', // Belum Berkembang (<50)
  MB: 'MB', // Mulai Berkembang (50-69)
  BSH: 'BSH', // Berkembang Sesuai Harapan (70-84)
  SB: 'SB', // Sangat Berkembang (>=85)
} as const
export type KriteriaMerdeka = typeof KRITERIA_MERDEKA[keyof typeof KRITERIA_MERDEKA]

export const KRITERIA_PENILAIAN = {
  MERDEKA: 'MERDEKA',
  K13: 'K13',
} as const
export type KriteriaPenilaian = typeof KRITERIA_PENILAIAN[keyof typeof KRITERIA_PENILAIAN]

export const JADWAL_STATUS = {
  SCHEDULED: 'scheduled',
  ACTIVE: 'active',
  COMPLETED: 'completed',
} as const
export type JadwalStatus = typeof JADWAL_STATUS[keyof typeof JADWAL_STATUS]

export const SISWA_STATUS = {
  IN_PROGRESS: 'in_progress',
  SELESAI: 'selesai',
  BELUM_MULAI: 'belum_mulai',
} as const
export type SiswaStatus = typeof SISWA_STATUS[keyof typeof SISWA_STATUS]

// ============================================================================
// API Response Envelope
// ============================================================================

export interface ApiResponse<T = unknown> {
  status: 'success' | 'error'
  data?: T
  errors?: ApiError[]
  meta?: {
    timestamp: string
    version: string
  }
}

export interface ApiError {
  code: string
  message: string
  field?: string
}

export interface PaginationMeta {
  total: number
  page: number
  limit: number
  pages: number
}

// ============================================================================
// Question Banks (Bank Soal)
// ============================================================================

export interface BankSoal {
  id: number
  nama: string
  kurikulum: Kurikulum // Always 'MERDEKA'
  pendekatan_pembelajaran?: PendekatanPembelajaran
  institusi_type?: InstitusiType
  jenjang: Jenjang
  kelas: string // comma-separated: "7,8,9"
  fase?: Fase
  mapel_id: number
  mapel_nama: string
  deskripsi?: string
  total_soal: number
  breakdown?: {
    pilihan_ganda: number
    essay: number
    menjodohkan: number
  }
  capaian_pembelajaran?: CapaianPembelajaranSummary[]
  created_by: string
  created_at: string
  updated_at: string
}

export interface BankSoalListResponse {
  banks: BankSoal[]
  pagination: PaginationMeta
}

export interface BankSoalFilters {
  page?: number
  limit?: number
  kurikulum?: Kurikulum // Always MERDEKA
  pendekatan_pembelajaran?: PendekatanPembelajaran
  institusi_type?: InstitusiType
  jenjang?: Jenjang
  kelas?: string
  mapel_id?: number
  search?: string
}

export interface CreateBankPayload {
  nama: string
  kurikulum: Kurikulum // Always 'MERDEKA'
  pendekatan_pembelajaran?: PendekatanPembelajaran
  institusi_type?: InstitusiType
  jenjang: Jenjang
  kelas: string
  fase?: Fase
  mapel_id: number
  deskripsi?: string
}

export interface UpdateBankPayload extends Partial<CreateBankPayload> {}

// ============================================================================
// Questions (Soal)
// ============================================================================

export interface Question {
  id: number
  bank_soal_id: number
  pertanyaan: string
  tipe: QuestionType
  tingkat_kesulitan: TingkatKesulitan
  poin: number
  opsi?: QuestionOption[]
  pembahasan?: string
  media?: QuestionMedia[]
  capaian_pembelajaran?: CapaianPembelajaran
  profil_pelajar?: ProfilPelajar
  asesmen_type?: AsesmenType
  pendekatan_tags?: PendekatanTags
  has_media: boolean
  created_by: string
  created_at: string
  updated_at: string
}

// Pendekatan-specific tags
export interface PendekatanTags {
  // Deep Learning
  tingkat_kedalaman?: TingkatKedalaman
  koneksi_mapel?: string[]
  real_world_context?: boolean
  
  // Cinta (Madrasah)
  dimensi_cinta?: DimensiCinta[]
  akhlak?: Akhlak[]
  referensi?: string // e.g., "QS Ar-Rahman 33" or "Hadits Bukhari 1426"
  integrasi_nilai?: string
}

export interface QuestionOption {
  label: string // A, B, C, D, E
  text: string
  is_correct: boolean
}

export interface QuestionMedia {
  id: number
  type: 'image' | 'audio' | 'video'
  url: string
  filename: string
  size: number
}

export interface QuestionListResponse {
  questions: Question[]
  pagination: PaginationMeta
}

export interface QuestionFilters {
  page?: number
  limit?: number
  tipe?: QuestionType
  tingkat?: TingkatKesulitan
  cp_id?: number
  has_media?: boolean
  search?: string
}

export interface CreateQuestionPayload {
  pertanyaan: string
  tipe: QuestionType
  tingkat_kesulitan: TingkatKesulitan
  poin: number
  capaian_pembelajaran_id: number
  profil_pelajar?: ProfilPelajar
  asesmen_type?: AsesmenType
  pendekatan_tags?: PendekatanTags
  pembahasan?: string
  opsi?: Array<{
    label: string
    text: string
    is_correct: boolean
  }>
}

export interface UpdateQuestionPayload extends Partial<CreateQuestionPayload> {}

// ============================================================================
// Capaian Pembelajaran (CP)
// ============================================================================

export interface CapaianPembelajaran {
  id: number
  kode: string // e.g., "MAT.D.1"
  deskripsi: string
  fase: Fase
  kelas_applicable?: string
  mapel_id: number
  mapel_nama: string
  elemen: string
  sub_elemen: string
  contoh_aktivitas?: string
  jumlah_soal?: number
  created_at: string
}

export interface CapaianPembelajaranSummary {
  id: number
  kode: string
  deskripsi: string
  jumlah_soal: number
}

export interface CapaianPembelajaranListResponse {
  capaian_pembelajaran: CapaianPembelajaran[]
}

export interface CapaianPembelajaranFilters {
  mapel_id?: number
  fase?: Fase
  search?: string
}

export interface CreateCapaianPembelajaranPayload {
  kode: string
  deskripsi: string
  fase: Fase
  mapel_id: number
  elemen: string
  sub_elemen: string
  contoh_aktivitas?: string
}

// ============================================================================
// Profil Pelajar Pancasila
// ============================================================================

export interface ProfilPelajar {
  dimensi: string[] // ["beriman", "mandiri", "bernalar_kritis", ...]
  sub_elemen: string[] // ["akhlak_mulia", "memperoleh_dan_memproses_informasi", ...]
}

// Valid dimensi Profil Pelajar
export const PROFIL_PELAJAR_DIMENSI = {
  BERIMAN: 'beriman',
  MANDIRI: 'mandiri',
  GOTONG_ROYONG: 'gotong_royong',
  BERNALAR_KRITIS: 'bernalar_kritis',
  KREATIF: 'kreatif',
  BERKEBHINEKAAN_GLOBAL: 'berkebhinekaan_global',
} as const

// ============================================================================
// Exam Schedules (Jadwal)
// ============================================================================

export interface Jadwal {
  id: number
  nama: string
  bank_soal_id: number
  bank_nama: string
  kelas_id: number
  kelas_nama: string
  mapel_id: number
  mapel_nama: string
  tanggal_mulai: string // ISO8601
  tanggal_selesai: string // ISO8601
  durasi: number // minutes
  jumlah_soal: number
  acak_soal: boolean
  acak_opsi: boolean
  tampilkan_hasil: boolean
  kriteria_penilaian: KriteriaPenilaian
  breakdown_kriteria?: {
    BB?: string
    MB?: string
    BSH?: string
    SB?: string
  }
  peserta?: {
    total: number
    selesai: number
    sedang_mengerjakan: number
    belum_mulai: number
  }
  status: JadwalStatus
  total_siswa?: number
  siswa_selesai?: number
  created_by: string
  created_at: string
}

export interface JadwalListResponse {
  jadwal: Jadwal[]
  pagination: PaginationMeta
}

export interface JadwalFilters {
  status?: JadwalStatus
  kelas_id?: number
  mapel_id?: number
  tanggal_mulai?: string
  tanggal_selesai?: string
}

export interface CreateJadwalPayload {
  nama: string
  bank_soal_id: number
  kelas_id: number
  mapel_id: number
  tanggal_mulai: string
  tanggal_selesai: string
  durasi: number
  jumlah_soal: number
  acak_soal: boolean
  acak_opsi: boolean
  tampilkan_hasil: boolean
  kriteria_penilaian?: KriteriaPenilaian
}

export interface UpdateJadwalPayload extends Partial<CreateJadwalPayload> {}

// ============================================================================
// Student Answers & Progress
// ============================================================================

export interface StudentProgress {
  jadwal_id: number
  siswa_id: number
  siswa_nama: string
  status: SiswaStatus
  waktu_mulai: string | null
  waktu_selesai: string | null
  durasi_terpakai: number // seconds
  durasi_total: number // seconds
  soal_dijawab: number
  soal_total: number
  progress_pct: number
}

export interface SubmitAnswerPayload {
  soal_id: number
  jawaban: string | null
  waktu_jawab: number // seconds
  ragu_ragu?: boolean
}

export interface FinishExamPayload {
  confirm: true
}

export interface FinishExamResponse {
  jadwal_id: number
  siswa_id: number
  waktu_selesai: string
  total_waktu: number
  soal_dijawab: number
  nilai: number
  kriteria: KriteriaMerdeka
}

// ============================================================================
// Results & Reports
// ============================================================================

export interface ExamResults {
  jadwal: {
    id: number
    nama: string
    tanggal: string
    kelas: string
  }
  statistik: {
    total_siswa: number
    sudah_selesai: number
    belum_selesai: number
    nilai_tertinggi: number
    nilai_terendah: number
    nilai_rata_rata: number
    breakdown_kriteria: {
      SB: number
      BSH: number
      MB: number
      BB: number
    }
  }
  hasil: StudentResult[]
}

export interface StudentResult {
  siswa_id: number
  siswa_nama: string
  nis: string
  nilai: number
  kriteria: KriteriaMerdeka
  benar: number
  salah: number
  kosong: number
  waktu_pengerjaan: number
  status: string
}

export interface StudentResultDetail {
  siswa: {
    id: number
    nama: string
    nis: string
    kelas: string
  }
  jadwal: {
    id: number
    nama: string
  }
  nilai: {
    total: number
    kriteria: KriteriaMerdeka
    benar: number
    salah: number
    kosong: number
  }
  waktu: {
    mulai: string
    selesai: string
    durasi: number
  }
  breakdown_cp: Array<{
    cp_kode: string
    cp_deskripsi: string
    jumlah_soal: number
    benar: number
    persen: number
  }>
  jawaban: Array<{
    soal_id: number
    pertanyaan: string
    jawaban_siswa: string
    jawaban_benar: string
    is_correct: boolean
    poin: number
    waktu_jawab: number
  }>
}

// ============================================================================
// Analytics
// ============================================================================

export interface QuestionAnalytics {
  soal_id: number
  pertanyaan: string
  statistik: {
    total_dijawab: number
    benar: number
    salah: number
    tingkat_kesulitan_aktual: number
    tingkat_kesulitan_teoritis: TingkatKesulitan
    discrimination_index: number
    rekomendasi: string
  }
  breakdown_opsi: Array<{
    opsi: string
    dipilih: number
    persen: number
    is_correct: boolean
  }>
}

export interface CPAchievementOverview {
  periode: string
  kelas: string
  mapel: string
  overview: {
    total_cp: number
    cp_tercapai: number
    persen_ketercapaian: number
  }
  detail_cp: Array<{
    cp_kode: string
    cp_deskripsi: string
    rata_rata_kelas: number
    kriteria_dominan: KriteriaMerdeka
    siswa_tercapai: number
    siswa_total: number
    persen: number
  }>
}

// ============================================================================
// Feature Flags
// ============================================================================

export interface CbtV2FeatureFlags {
  enabled: boolean
  questionBankEnabled: boolean
  schedulingEnabled: boolean
  executionEnabled: boolean
  gradingEnabled: boolean
}

// ============================================================================
// Utility Types
// ============================================================================

export type OrderBy = 'nilai' | 'nama' | 'created_at' | 'updated_at'
export type Order = 'asc' | 'desc'

export interface ExportFormat {
  format: 'xlsx' | 'csv'
}
