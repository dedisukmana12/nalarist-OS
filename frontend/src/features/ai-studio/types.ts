import { z } from 'zod'

export interface AiStudioStats {
  total_proyek: number
  total_media: number
  total_slide: number
  total_gambar: number
  total_modul: number
  total_terbit: number
  proyek_lengkap: number
  proyek_berjalan: number
}

export interface AiProyekItem {
  id: number
  id_tp: number
  id_smt: number
  id_guru: number
  id_mapel: number
  nama_mapel: string | null
  kode_mapel: string | null
  fase: string
  tingkat: string
  judul_proyek: string
  id_cp: number | null
  status_tahap: 'draft' | 'tp_done' | 'prota_done' | 'modul_done' | 'complete'
  updated_at: string
  created_at: string
}

export interface AiMediaItem {
  id: number
  id_proyek: number | null
  id_guru: number
  jenis_media: 'slide_pptx' | 'gambar_diagram' | 'audio_tts' | 'video_storyboard' | 'lkpd_docx'
  judul_media: string
  judul_proyek: string | null
  file_path: string
  file_size: number
  prompt_digunakan: string | null
  terbit_ke_materi: number
  id_materi_terkait: number | null
  created_at: string
}

export interface MapelOption { id_mapel: number; nama_mapel: string; kode: string }
export interface CpOption { id: number; elemen: string; narasi_cp: string; sumber_regulasi: string }
export interface AiQuota { limit: number; used: number; remaining: number; mode: string; monthly?: number; bonus?: number }

export interface AiStudioOverview {
  stats: AiStudioStats
  proyek_list: AiProyekItem[]
  media_list: AiMediaItem[]
  mapel_list: MapelOption[]
  ai_provider: { engine_label?: string; provider?: string; label: string; model: string; configured: boolean }
  quota?: AiQuota
}

export interface AiChatSession {
  id: number
  user_id: number
  role: string
  title: string
  preset: string
  scope: 'dinas' | 'kemenag'
  model: string | null
  is_pinned: number
  is_archived: number
  message_count?: number
  last_preview?: string | null
  created_at: string
  updated_at: string
}

export interface AiChatMessage {
  id: number
  session_id: number
  role: 'user' | 'assistant'
  content: string
  model?: string | null
  latency_ms?: number | null
  cited_sources?: Array<{ doc_code: string; title: string; scope: string; category: string }>
  created_at: string
}

export interface AiSkill {
  code: string
  label: string
  short: string
  scope: string
  category: string
  description: string
  starter: string
}

export interface AiKnowledgeDoc {
  id: number
  doc_code: string
  title: string
  scope: 'umum' | 'dinas' | 'kemenag'
  category: string
  format: string
  tags: string
  priority: number
  is_active: number
  is_builtin: number
  chunk_count: number
  created_at: string
  updated_at: string
}

export interface AiKnowledgeChunk {
  id: number
  doc_id: number
  doc_code: string
  title: string
  chunk_title: string
  content: string
  score: number
}

export interface AiSettings {
  engine_label: string
  provider: string
  provider_label: string
  api_url: string
  model: string
  timeout: number
  mode: 'managed' | 'byok'
  has_api_key: boolean
  masked_api_key: string
  presets: Record<string, { label: string; url: string; default_model: string; models: string[]; requires_api_key: boolean; managed?: boolean; notes?: string }>
  quota: AiQuota | null
  usage_logs: Array<{ id: number; provider: string; model: string; credits_used: number; ym: string; created_at: string }>
  daily_limit_per_user: number
}

export interface AiCopilotResult { type: string; result: string; school: string }

export const CreateProyekSchema = z.object({
  judul_proyek: z.string().min(3, 'Judul proyek minimal 3 karakter'),
  id_mapel: z.coerce.number().int().positive('Pilih mata pelajaran'),
  fase: z.enum(['A', 'B', 'C', 'D', 'E', 'F']),
  tingkat: z.string().min(1, 'Pilih kelas/tingkat'),
  id_cp: z.string().optional(),
})
export type CreateProyekForm = z.infer<typeof CreateProyekSchema>

export const GenerateSlideSchema = z.object({
  topik: z.string().min(3, 'Topik presentasi minimal 3 karakter'),
  id_mapel: z.coerce.number().int().positive('Pilih mata pelajaran'),
  fase: z.enum(['A', 'B', 'C', 'D', 'E', 'F']),
  durasi: z.string().min(1),
  gaya: z.string().min(1),
  id_proyek: z.coerce.number().optional(),
})
export type GenerateSlideForm = z.infer<typeof GenerateSlideSchema>

export const GenerateGambarSchema = z.object({
  deskripsi: z.string().min(5, 'Deskripsi visual minimal 5 karakter'),
  id_mapel: z.coerce.number().int().positive('Pilih mata pelajaran'),
  gaya: z.string().min(1),
  rasio: z.string().min(1),
  target_kelas: z.string().min(1),
  id_proyek: z.coerce.number().optional(),
})
export type GenerateGambarForm = z.infer<typeof GenerateGambarSchema>

export const KnowledgeDocSchema = z.object({
  doc_code: z.string().min(2, 'Kode dokumen wajib diisi'),
  title: z.string().min(3, 'Judul minimal 3 karakter'),
  scope: z.enum(['umum', 'dinas', 'kemenag']),
  category: z.string().min(1),
  tags: z.string().optional(),
  content: z.string().optional(),
})
export type KnowledgeDocForm = z.infer<typeof KnowledgeDocSchema>

export const CopilotSchema = z.object({
  type: z.enum(['sambutan_kepsek', 'hero_headline', 'program_unggulan', 'seo_meta', 'artikel_berita']),
  prompt: z.string().optional(),
})
export type CopilotForm = z.infer<typeof CopilotSchema>

export const AiSettingsSchema = z.object({
  ai_provider: z.string().min(1),
  ai_api_url: z.string().refine((value) => value === '' || z.string().url().safeParse(value).success, 'URL harus valid'),
  ai_model: z.string().min(1, 'Model wajib diisi'),
  ai_api_key: z.string().optional(),
  ai_timeout: z.coerce.number().min(30).max(600),
  daily_limit_per_user: z.coerce.number().min(0).max(1000),
})
export type AiSettingsForm = z.infer<typeof AiSettingsSchema>
