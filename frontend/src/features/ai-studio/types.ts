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

export interface MapelOption {
  id_mapel: number
  nama_mapel: string
  kode: string
}

export interface CpOption {
  id: number
  elemen: string
  narasi_cp: string
  sumber_regulasi: string
}

export interface AiStudioOverview {
  stats: AiStudioStats
  proyek_list: AiProyekItem[]
  media_list: AiMediaItem[]
  mapel_list: MapelOption[]
  ai_provider: {
    label: string
    model: string
    configured: boolean
  }
}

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
})
export type GenerateSlideForm = z.infer<typeof GenerateSlideSchema>

export const GenerateGambarSchema = z.object({
  deskripsi: z.string().min(5, 'Deskripsi visual minimal 5 karakter'),
  id_mapel: z.coerce.number().int().positive('Pilih mata pelajaran'),
  gaya: z.string().min(1),
  rasio: z.string().min(1),
  target_kelas: z.string().min(1),
})
export type GenerateGambarForm = z.infer<typeof GenerateGambarSchema>
