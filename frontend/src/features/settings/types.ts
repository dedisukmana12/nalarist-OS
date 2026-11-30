import { z } from 'zod'
import type { Terminology } from '../../lib/terminology'

export interface SchoolProfile {
  id_setting: number
  kode_sekolah: string
  sekolah: string
  nama_aplikasi: string
  jenjang: number
  jenjang_label: string
  jenjang_code: string
  network_preset: string
  terminology: Terminology
  feature_preset: Record<string, boolean>
  suggested_features: Record<string, boolean>
  naungan: string
  npsn: string
  nss: string
  alamat: string
  desa: string
  kecamatan: string
  kabupaten: string
  kota: string
  provinsi: string
  kode_pos: string
  telp: string
  email: string
  web: string
  kepsek: string
  nip: string
  kota_rapor: string
  tanggal_rapor: string | null
  logo_url: string | null
  logo_kanan_url: string | null
  kop_url: string | null
  stempel_url: string | null
  jenjang_options: string[]
  jenjang_code_options: Record<string, string>
  network_preset_options: Record<string, string>
  naungan_options: string[]
}

export interface OnboardingStep {
  key: string
  title: string
  completed: boolean
  description: string
  action_path: string
  action_label: string
}

export interface OnboardingStatus {
  completed: number
  total: number
  percent: number
  is_complete: boolean
  steps: OnboardingStep[]
  counts: {
    mapel: number
    guru: number
    kelas: number
    siswa: number
    presensi_config: number
    pos_tarif: number
  }
}

export const SchoolProfileSchema = z.object({
  kode_sekolah: z.string().max(10, 'Maksimal 10 karakter').optional().or(z.literal('')),
  sekolah: z.string().trim().min(1, 'Nama sekolah wajib diisi').max(50, 'Maksimal 50 karakter'),
  nama_aplikasi: z.string().trim().min(1, 'Nama aplikasi wajib diisi').max(100, 'Maksimal 100 karakter'),
  jenjang_label: z.string().min(1, 'Pilih jenjang'),
  jenjang_code: z.string().min(1, 'Pilih kode jenjang'),
  network_preset: z.string().min(1, 'Pilih preset jaringan'),
  naungan: z.string().min(1, 'Pilih naungan'),
  npsn: z.string().max(10, 'Maksimal 10 karakter').optional().or(z.literal('')),
  nss: z.string().max(20, 'Maksimal 20 karakter').optional().or(z.literal('')),
  alamat: z.string().max(2000, 'Maksimal 2.000 karakter').optional().or(z.literal('')),
  desa: z.string().max(100, 'Maksimal 100 karakter').optional().or(z.literal('')),
  kecamatan: z.string().max(50, 'Maksimal 50 karakter').optional().or(z.literal('')),
  kabupaten: z.string().max(100, 'Maksimal 100 karakter').optional().or(z.literal('')),
  kota: z.string().max(30, 'Maksimal 30 karakter').optional().or(z.literal('')),
  provinsi: z.string().max(100, 'Maksimal 100 karakter').optional().or(z.literal('')),
  kode_pos: z.string().regex(/^\d{5}$/, 'Kode pos harus 5 digit').optional().or(z.literal('')),
  telp: z.string().max(20, 'Maksimal 20 karakter').optional().or(z.literal('')),
  email: z.union([z.literal(''), z.string().email('Email tidak valid').max(50, 'Maksimal 50 karakter')]).optional(),
  web: z.union([z.literal(''), z.string().url('Website harus menggunakan URL http/https').max(50, 'Maksimal 50 karakter')]).optional(),
  kepsek: z.string().trim().min(1, 'Nama kepala sekolah wajib diisi').max(50, 'Maksimal 50 karakter'),
  nip: z.string().max(30, 'Maksimal 30 karakter').optional().or(z.literal('')),
  kota_rapor: z.string().max(100, 'Maksimal 100 karakter').optional().or(z.literal('')),
  tanggal_rapor: z.string().optional().or(z.literal('')),
})

export type SchoolProfileForm = z.infer<typeof SchoolProfileSchema>
