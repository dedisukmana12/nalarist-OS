import { z } from 'zod'

export interface PublicSchool {
  name: string
  tagline: string
  address: string
  phone: string
  email: string
  logo: string
  headmaster: string
}

export interface PortalConfig {
  site_title: string
  tagline: string
  about_text: string
  sambutan_kepala: string
  nama_kepala: string
  foto_kepala: string
  hero_badge: string
  hero_headline: string
  hero_subheadline: string
  hero_cta_text: string
  hero_cta_url: string
  video_profil_url: string
  gdrive_brochure_url: string
  primary_color: string
  secondary_color: string
  seo_description: string
}

export interface PortalSectionItem {
  id: number
  title: string
  subtitle: string
  content_html: string
  icon_class: string
  media_url: string
  badge: string
  cta_text: string
  cta_url: string
  sort_order: number
}

export interface PortalSection {
  id: number
  title: string
  subtitle: string
  badge: string
  section_type: string
  sort_order: number
  items: PortalSectionItem[]
}

export interface PortalPostSummary {
  id: number
  title: string
  slug: string
  category: string
  summary: string
  cover_url: string
  author_name: string
  published_at: string
  views: number
  seo_title: string
  seo_description: string
  seo_keywords: string
}

export interface PortalPostDetail extends PortalPostSummary { content_html: string }

export interface PortalOverview {
  school: PublicSchool
  config: PortalConfig
  gallery: string[]
  sections: PortalSection[]
  posts: PortalPostSummary[]
}

export interface PortalPostResponse {
  school: PublicSchool
  post: PortalPostDetail
  recents: PortalPostSummary[]
}

export interface PpdbOverview {
  school: PublicSchool
  gelombang: {
    id: number
    nama: string
    tgl_mulai: string
    tgl_selesai: string
    tgl_pengumuman: string | null
    kuota: number
    biaya_daftar: number
    keterangan: string
  } | null
  jalur: Array<{ id: number; kode: string; nama: string; deskripsi: string; syarat_khusus: string }>
  metode_bayar: Array<{ id: number; kode: string; nama: string; tipe: string; instruksi: string }>
}

export interface PpdbTimelineStep {
  key: string
  label: string
  state: 'done' | 'current' | 'attention' | 'pending'
  timestamp: string | null
  note: string
}

export interface PpdbParentNotification {
  id: number
  peserta_id: number
  event_key: string
  title: string
  body: string
  deep_link: string | null
  web_url: string | null
  is_read: boolean
  read_at: string | null
  created_at: string
}

export interface PpdbStatus {
  peserta_id?: number
  no_peserta: string
  nama_lengkap: string
  nisn_masked: string
  nik_masked: string
  tanggal_lahir_masked: string
  no_hp_masked: string
  email_masked: string
  nama_gelombang: string
  nama_jalur: string
  biaya_daftar: number
  status_bayar: string
  status_berkas: string
  catatan_berkas?: string
  status_kelulusan: string
  status_daftar_ulang?: string
  nilai_tes: number | null
  catatan_seleksi: string
  tgl_pengumuman: string | null
  stage?: string | null
  stage_label?: string | null
  jadwal_seleksi?: string | null
  batas_daftar_ulang?: string | null
  daftar_ulang_instructions?: string | null
  kelas_diterima?: string | null
  is_official_student?: boolean
  timeline?: PpdbTimelineStep[]
  unread_notifications?: number
  preferences?: { pref_whatsapp: boolean; pref_push: boolean; pref_in_app: boolean }
  berkas: Array<{ id: number; jenis_berkas: string; nama_file: string; ukuran_kb: number; status_verifikasi: string; catatan: string; created_at: string }>
}

export interface AlumniProfile {
  id: number | null
  nama_lengkap: string
  tahun_lulus: string
  status_kegiatan: string
  instansi_kampus: string
  jabatan_jurusan: string
  kota_domisili: string
  negara_domisili: string
  foto_profil_url: string
  link_linkedin: string
  bio_singkat: string
  is_verified: number
  no_hp_masked?: string
}

export interface AlumniOrganisation {
  id: number
  level_organisasi: string
  tahun_angkatan: string
  nama_organisasi: string
  periode_bakti: string
  visi_misi: string
  kontak_resmi: string
  is_aktif: number
  pengurus: Array<{ id: number; nama_pejabat: string; jabatan: string; departemen: string; urutan: number }>
}

export interface AlumniReunion {
  id: number
  judul_reuni: string
  skala: string
  target_angkatan: string
  tanggal_acara: string
  waktu_acara: string
  lokasi_tempat: string
  link_maps: string
  biaya_kontribusi: number
  deskripsi_acara: string
  status_acara: string
}

export interface AlumniForumComment {
  id: number
  nama_komentator: string
  tahun_angkatan: string
  isi_komentar: string
  created_at: string
}

export interface AlumniForumPost {
  id: number
  nama_penulis: string
  tahun_angkatan: string
  kategori: string
  judul: string
  isi_konten: string
  link_lampiran: string
  total_suka: number
  created_at: string
  komentar: AlumniForumComment[]
}

export interface AlumniOverview {
  school: PublicSchool
  stats: { total_alumni: number; total_reuni: number; total_post: number; total_loker: number }
  directory: AlumniProfile[]
  years: string[]
  organisations: AlumniOrganisation[]
  reunions: AlumniReunion[]
  forum: AlumniForumPost[]
  profile: AlumniProfile | null
}

export interface SuratVerification {
  valid: boolean
  message?: string
  school: { name: string }
  nomor_surat?: string
  perihal?: string
  tanggal_surat?: string
  pengirim_tujuan?: string
  jenis?: string
  status?: string
  penandatangan?: string
  sekolah?: string
  verify_token?: string
}

export interface SaasPackage {
  id: number
  kode: string
  nama: string
  harga_bulanan: number
  harga_tahunan: number
  max_siswa: number
  ai_quota_monthly: number
  include_custom_domain: number
  features: Record<string, boolean>
}

export interface SaasLanding {
  packages: SaasPackage[]
  stats: { tenants: number; modules: number; uptime: string }
}

export const PpdbRegisterSchema = z.object({
  website: z.string().optional(),
  gelombang_id: z.coerce.number().positive(),
  jalur_id: z.coerce.number().positive(),
  referral_code: z.string().max(30).optional().or(z.literal('')),
  nisn: z.string().regex(/^\d{10}$/, 'NISN harus 10 digit.'),
  nik: z.string().regex(/^\d{16}$/, 'NIK harus 16 digit.').optional().or(z.literal('')),
  nama_lengkap: z.string().min(3),
  jenis_kelamin: z.enum(['L', 'P']),
  tempat_lahir: z.string().optional(),
  tanggal_lahir: z.string().optional(),
  agama: z.string().optional(),
  sekolah_asal: z.string().optional(),
  no_hp: z.string().min(9),
  email: z.string().email().optional().or(z.literal('')),
  alamat_lengkap: z.string().optional(),
  rt: z.string().optional(),
  rw: z.string().optional(),
  kelurahan: z.string().optional(),
  kecamatan: z.string().optional(),
  kabupaten: z.string().optional(),
  provinsi: z.string().optional(),
  nama_ayah: z.string().optional(),
  pekerjaan_ayah: z.string().optional(),
  nohp_ayah: z.string().optional(),
  nama_ibu: z.string().optional(),
  pekerjaan_ibu: z.string().optional(),
  nohp_ibu: z.string().optional(),
  nama_wali: z.string().optional(),
  nohp_wali: z.string().optional(),
})
export type PpdbRegisterForm = z.infer<typeof PpdbRegisterSchema>

export const PpdbLoginSchema = z.object({
  website: z.string().optional(),
  no_peserta: z.string().min(3),
  auth_pin: z.string().regex(/^\d{6}$/, 'PIN harus 6 digit.'),
})
export type PpdbLoginForm = z.infer<typeof PpdbLoginSchema>

const uploadFile = z.instanceof(File).refine((file) => file.size > 0, 'Pilih berkas terlebih dahulu.')
export const DocumentUploadSchema = z.object({ website: z.string().optional(), jenis_berkas: z.enum(['kartu_keluarga', 'akta_kelahiran', 'ijazah_skhun', 'rapor', 'pas_foto', 'sertifikat_prestasi', 'kip_pkh', 'lainnya']), file_berkas: uploadFile })
export type DocumentUploadForm = z.infer<typeof DocumentUploadSchema>
export const PaymentUploadSchema = z.object({ website: z.string().optional(), metode_id: z.coerce.number().positive(), bukti_bayar: uploadFile })
export type PaymentUploadForm = z.infer<typeof PaymentUploadSchema>

export const AlumniOtpRequestSchema = z.object({ website: z.string().optional(), no_hp: z.string().min(9), nama: z.string().optional(), tahun_lulus: z.string().regex(/^\d{4}$/, 'Tahun lulus harus 4 digit.').optional().or(z.literal('')) })
export type AlumniOtpRequestForm = z.infer<typeof AlumniOtpRequestSchema>
export const AlumniOtpVerifySchema = z.object({ website: z.string().optional(), no_hp: z.string().min(9), otp_code: z.string().regex(/^\d{6}$/, 'OTP harus 6 digit.'), nama: z.string().optional(), tahun_lulus: z.string().optional() })
export type AlumniOtpVerifyForm = z.infer<typeof AlumniOtpVerifySchema>
export const RsvpSchema = z.object({ website: z.string().optional(), id_reuni: z.coerce.number().positive(), nama_peserta: z.string().min(3), tahun_angkatan: z.string().optional(), no_hp: z.string().min(9), status_kehadiran: z.enum(['hadir', 'tidak_hadir', 'ragu']), jumlah_orang: z.coerce.number().int().min(1).max(10), pesan_kesan: z.string().optional() })
export type RsvpForm = z.infer<typeof RsvpSchema>
export const ForumPostSchema = z.object({ website: z.string().optional(), judul: z.string().min(3), isi_konten: z.string().min(5), kategori: z.enum(['loker_karir', 'kabar_alumni', 'diskusi_santai', 'baksos_donasi']), link_lampiran_gdrive: z.string().optional() })
export type ForumPostForm = z.infer<typeof ForumPostSchema>
export const ForumCommentSchema = z.object({ website: z.string().optional(), id_post: z.coerce.number().positive(), isi_komentar: z.string().min(2) })
export type ForumCommentForm = z.infer<typeof ForumCommentSchema>

export const LeadSchema = z.object({
  website: z.string().optional(),
  nama_pic: z.string().min(3),
  nama_sekolah: z.string().min(3),
  jabatan: z.string().optional(),
  jenjang: z.enum(['SD / MI', 'SMP / MTs', 'SMA / MA', 'SMK', 'Yayasan / Multi-Unit']),
  kabupaten_kota: z.string().optional(),
  rentang_siswa: z.enum(['< 150 siswa', '150 - 300 siswa', '301 - 600 siswa', '601 - 1.000 siswa', '> 1.000 siswa']),
  no_wa: z.string().min(9),
  kebutuhan_utama: z.string().optional(),
  catatan: z.string().optional(),
  paket_minat: z.string().optional(),
  promo_code: z.string().max(60).optional(),
  butuh_custom_domain: z.boolean().optional(),
  ref: z.string().optional(),
})
export type LeadForm = z.infer<typeof LeadSchema>
