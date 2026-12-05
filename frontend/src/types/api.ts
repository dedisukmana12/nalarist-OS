import { z } from 'zod'
import type { Terminology } from '../lib/terminology'

export interface ApiMeta {
  tenant: string
  csrf_token: string
  server_time: string
  page?: number
  per_page?: number
  total?: number
  total_pages?: number
}
export interface ApiSuccess<T> { success: true; message: string; data: T; meta: ApiMeta }
export interface ApiFailure { success: false; code: string; message: string; errors?: Record<string, string[]> }

export interface Period { id_tp: number; tahun: string | null; id_smt: number; semester: string | null }

export type UserRole = 'admin' | 'ktu' | 'guru' | 'kesiswaan' | 'bk' | 'bendahara' | 'pengawas' | 'komite' | 'siswa' | 'orangtua'

export interface ModulePermission {
  view: boolean
  manage: boolean
  view_sensitive?: boolean
  read_confidential?: boolean
  write?: boolean
  delete?: boolean
  soft_archive?: boolean
  tppk_confidential?: boolean
  ptk_protection?: boolean
  unlock_request?: boolean
  unlock_review?: boolean
  unlock_approve?: boolean
  hitl_approve?: boolean
  kas_kelas_voluntary_only?: boolean
  parental_consent_guard?: boolean
  view_own?: boolean
  checkin?: boolean
  journal?: boolean
  export?: boolean
  self_checkin?: boolean
  self_leave?: boolean
  teach?: boolean
  proktor?: boolean
  kas_kelas?: boolean
  input?: boolean
  approve?: boolean
  surat_view?: boolean
  surat_manage?: boolean
  diagnostik?: boolean
  tahfidz?: boolean
  uks_manage?: boolean
  kantin_manage?: boolean
  akreditasi?: boolean
}

export interface UserPermissions {
  eksekutif: ModulePermission
  master: ModulePermission & { view_sensitive: boolean }
  presensi: ModulePermission & { view_own: boolean; checkin: boolean; journal: boolean; export: boolean }
  sdm: ModulePermission & { view_own: boolean; self_checkin: boolean; self_leave: boolean }
  jadwal: ModulePermission & { view_own: boolean }
  elearning: ModulePermission & { teach: boolean }
  kurikulum: ModulePermission & { teach: boolean }
  keuangan: ModulePermission & { kas_kelas: boolean }
  keuangan_institusi: ModulePermission & { input: boolean; approve: boolean }
  cbt: ModulePermission & { teach: boolean; proktor: boolean }
  rapor: ModulePermission & { teach: boolean; wali: boolean }
  bk: ModulePermission & { read_confidential: boolean; write: boolean; delete: boolean }
  kesiswaan: ModulePermission
  perpustakaan: ModulePermission
  sarpras: ModulePermission
  humas: ModulePermission
  ai_studio: ModulePermission
  operasional: ModulePermission & { surat_view: boolean; surat_manage: boolean; diagnostik: boolean; tahfidz: boolean; uks_manage: boolean; kantin_manage: boolean; akreditasi: boolean }
  webprofile: ModulePermission
  settings: ModulePermission
  siswa: ModulePermission
  orangtua: ModulePermission
  users: ModulePermission
  bk_access: boolean
  bk_confidential_read: boolean
  bk_write: boolean
}

export type PermissionModule = keyof Omit<UserPermissions, 'bk_access' | 'bk_confidential_read' | 'bk_write'>

export interface BootstrapData {
  user: {
    id: number; username: string; nama: string
    groups: string[]
    role: UserRole
    jabatan: {
      id: number; ids: number[]; label: string
      is_kepsek: boolean; is_waka: boolean; is_wali: boolean
      is_guru_wali?: boolean; is_ktu?: boolean; waka_bidang?: string[]
    } | null
    permissions: UserPermissions
  }
  school: {
    nama: string; nama_aplikasi: string; logo: string | null
    jenjang: string; network_preset: string; terminology: Terminology; suggested_features: Record<string, boolean>
  }
  tenant: { code: string; name: string; features: Record<string, boolean> }
  period: Period
  base_url: string
}

export interface Kpis {
  total_siswa: number; total_guru: number; total_tendik: number; gtk_hadir_hari_ini: number
  rata_nilai_rm: number; tp_perlu_bimbingan: number; projek_p5: number; disposisi_aktif: number
  saldo_institusi: number; serapan_rkas: number; bk_aktif: number; remedial_aktif: number
}

export type RiskLevel = 'kritis' | 'sedang' | 'pantau'

export interface EwsItem {
  id_siswa: number; nama_siswa: string; nis: string; nama_kelas: string
  skor_risiko: number; level_risiko: RiskLevel; sinyal_text: string
}

export interface IntervensiItem {
  id: number; id_siswa: number; nama_siswa: string | null; nis: string | null
  level_risiko: RiskLevel; ringkasan_sinyal: string | null; rencana_intervensi: string
  penanggung_jawab: string; status: 'terjadwal' | 'berjalan' | 'selesai'; created_at: string
}

export interface ExecutiveSummary {
  period: Period; kpis: Kpis; ews_radar: EwsItem[]; intervensi_list: IntervensiItem[]
}

export const IntervensiFormSchema = z.object({
  id_siswa: z.number().int().positive(),
  level_risiko: z.enum(['kritis', 'sedang', 'pantau']),
  ringkasan_sinyal: z.string(),
  penanggung_jawab: z.string().min(3, 'Minimal 3 karakter'),
  rencana_intervensi: z.string().min(5, 'Minimal 5 karakter'),
})
export type IntervensiForm = z.infer<typeof IntervensiFormSchema>
