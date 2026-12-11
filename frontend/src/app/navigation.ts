import type { LucideIcon } from 'lucide-react'
import {
  Award, BookOpen, Building2, CalendarRange, Database, FileText, Globe2, Handshake,
  HeartHandshake, Landmark, LayoutDashboard, Library, Megaphone, MessageSquare, MonitorCheck, QrCode, Settings,
  Sparkles, Trophy, UserPlus, Users, Wallet,
} from 'lucide-react'
import type { BootstrapData, ModulePermission, PermissionModule } from '../types/api'
import { canAccessModule, moduleFeatures } from '../lib/permissions'
import { tenantFeatureEnabled } from './permissions'

export interface NavigationItem {
  module: PermissionModule
  path: string
  label: string
  description: string
  keywords: string[]
  icon: LucideIcon
  abilities?: Array<keyof ModulePermission>
}

export interface NavigationGroup {
  key: string
  label: string
  description: string
  items: NavigationItem[]
}

export const navigationGroups: NavigationGroup[] = [
  {
    key: 'persiapan',
    label: 'Persiapan & Master',
    description: 'Fondasi data dan kesiapan sekolah',
    items: [
      { module: 'master', path: '/master', label: 'Data Master', description: 'Siswa, kelas, mapel, jurusan, dan periode', keywords: ['siswa', 'kelas', 'mapel', 'tahunajaran', 'semester'], icon: Database },
      { module: 'sdm', path: '/sdm', label: 'SDM & Direktori GTK', description: 'Guru, tendik, tugas, cuti, dan kehadiran', keywords: ['pegawai', 'tendik', 'guru', 'gtk', 'cuti', 'hadir'], icon: Users },
      { module: 'kesiswaan', path: '/ppdb', label: 'PPDB (Siswa Baru)', description: 'Pendaftaran, seleksi, daftar ulang, dan promosi', keywords: ['ppdb', 'spmb', 'pendaftaran', 'calon', 'seleksi', 'daftar ulang', 'promosi'], icon: UserPlus, abilities: ['manage'] },
      { module: 'presensi', path: '/referral-saya', label: 'Referral & Komisi Saya', description: 'Prospek PPDB dan estimasi komisi marketing', keywords: ['referral', 'marketing', 'affiliate', 'komisi', 'prospek', 'ppdb'], icon: Megaphone },
      { module: 'elearning', path: '/elearning', label: 'E-Learning & Jadwal', description: 'Jadwal KBM dan materi pembelajaran', keywords: ['jadwal', 'kbm', 'materi', 'tugas', 'kelas'], icon: CalendarRange },
      { module: 'users', path: '/users', label: 'Manajemen Akun', description: 'Role, akses, dan relasi akun', keywords: ['user', 'akun', 'role', 'password', 'orangtua', 'alumni'], icon: Users },
    ],
  },
  {
    key: 'operasional',
    label: 'KBM & Operasional Harian',
    description: 'Kegiatan belajar dan layanan sekolah',
    items: [
      { module: 'presensi', path: '/presensi', label: 'Presensi & Radar KBM', description: 'Kehadiran, izin, gerbang, dan WhatsApp', keywords: ['absen', 'hadir', 'izin', 'gerbang', 'wa', 'radar'], icon: QrCode },
      { module: 'presensi', path: '/pesan', label: '💬 Pesan', description: 'Direct message wali kelas ↔ orang tua', keywords: ['pesan', 'chat', 'messenger', 'wali kelas', 'orang tua', 'dm'], icon: MessageSquare },
      { module: 'bk', path: '/bk', label: 'Bimbingan Konseling', description: 'Konseling, disiplin, dan prestasi siswa', keywords: ['bk', 'konseling', 'disiplin', 'prestasi', 'rahasia'], icon: HeartHandshake },
      { module: 'kesiswaan', path: '/kesiswaan', label: 'Kesiswaan & Talenta', description: 'OSIM, layanan, dan proker siswa', keywords: ['osis', 'osim', 'talenta', 'layanan', 'ekstra'], icon: Trophy },
      { module: 'perpustakaan', path: '/perpustakaan', label: 'E-Perpustakaan', description: 'Katalog dan sirkulasi perpustakaan', keywords: ['buku', 'peminjaman', 'sirkulasi', 'katalog'], icon: Library },
      { module: 'sarpras', path: '/sarpras', label: 'Sarana & Prasarana', description: 'Inventaris, pemeliharaan, dan pinjam aset', keywords: ['aset', 'inventaris', 'ruang', 'pemeliharaan'], icon: Building2 },
      { module: 'humas', path: '/humas', label: 'Humas & Kemitraan', description: 'Tamu, komite, publikasi, dan kemitraan', keywords: ['tamu', 'komite', 'publikasi', 'kemitraan', 'humas'], icon: Handshake },
      { module: 'operasional', path: '/operasional', label: 'Operasional Sekolah', description: 'Surat, diagnostik, tahfidz, UKS, kantin, akreditasi', keywords: ['surat', 'disposisi', 'diagnostik', 'tahfidz', 'uks', 'kantin', 'akreditasi'], icon: FileText },
    ],
  },
  {
    key: 'evaluasi',
    label: 'Evaluasi & Pelaporan',
    description: 'Kurikulum, asesmen, dan karya AI',
    items: [
      { module: 'kurikulum', path: '/kurikulum', label: 'Kurikulum & Perangkat', description: 'CP/TP, ATP, modul, proker, dan supervisi', keywords: ['kurikulum', 'cp', 'tp', 'atp', 'modul', 'prota', 'promes'], icon: BookOpen },
      { module: 'cbt', path: '/cbt', label: 'CBT Command Center', description: 'Bank soal, jadwal, paket, dan proktor', keywords: ['ujian', 'soal', 'proktor', 'jadwal', 'nilai'], icon: MonitorCheck },
      { module: 'rapor', path: '/rapor', label: 'Rapor Merdeka & 8DPL', description: 'Nilai, rapor, wali kelas, dan cetak', keywords: ['rapor', 'nilai', 'wali', '8dpl', 'p5', 'cetak'], icon: Award },
      { module: 'ai_studio', path: '/ai-studio', label: 'NOS AI Studio', description: 'AI Engine, co-pilot, dan media ajar', keywords: ['ai', 'studio', 'copilot', 'gambar', 'slide', 'modul'], icon: Sparkles },
    ],
  },
  {
    key: 'tata-kelola',
    label: 'Keuangan & Tata Kelola',
    description: 'Anggaran, transaksi, dan profil publik',
    items: [
      { module: 'keuangan', path: '/keuangan', label: 'Keuangan', description: 'Tagihan, kasir, deposit, dan laporan', keywords: ['tagihan', 'spp', 'bayar', 'kasir', 'deposit', 'tunggakan'], icon: Wallet, abilities: ['view', 'kas_kelas'] },
      { module: 'keuangan_institusi', path: '/keuangan-institusi', label: 'Keuangan Institusi', description: 'RKAS, BKU, payroll, dan bukti transaksi', keywords: ['rkas', 'bku', 'payroll', 'gaji', 'institusi'], icon: Landmark },
      { module: 'webprofile', path: '/webprofile', label: 'Website Profil CMS', description: 'Konten portal publik dan identitas sekolah', keywords: ['website', 'portal', 'cms', 'berita', 'profil'], icon: Globe2 },
    ],
  },
  {
    key: 'pimpinan',
    label: 'Pimpinan & Pengaturan',
    description: 'Keputusan strategis dan konfigurasi sistem',
    items: [
      { module: 'eksekutif', path: '/eksekutif', label: 'Dashboard Eksekutif', description: 'KPI, radar EWS, dan tindak lanjut', keywords: ['dashboard', 'eksekutif', 'kpi', 'ews', 'intervensi'], icon: LayoutDashboard },
      { module: 'settings', path: '/pengaturan', label: 'Pengaturan Sekolah', description: 'Identitas, kop surat, dan setup wizard', keywords: ['pengaturan', 'settings', 'profil', 'sekolah', 'logo', 'kop', 'onboarding', 'wizard'], icon: Settings },
    ],
  },
]

export interface AvailableNavigationItem extends NavigationItem {
  groupKey: string
  groupLabel: string
}

export const moduleFeatureKeyMap = moduleFeatures

export function availableNavigation(boot: BootstrapData): AvailableNavigationItem[] {
  return navigationGroups.flatMap((group) => group.items
    .filter((item) => item.abilities
      ? item.abilities.some((ability) => canAccessModule(boot, item.module, ability))
      : canAccessModule(boot, item.module))
    .filter((item) => {
      const feature = moduleFeatures[item.module]
      return !feature || tenantFeatureEnabled(boot, feature)
    })
    .map((item) => ({ ...item, groupKey: group.key, groupLabel: group.label })))
}

export function navigationForLocation(items: AvailableNavigationItem[], pathname: string): AvailableNavigationItem[] {
  const normalized = pathname.replace(/^\/app/, '').replace(/\/+$/, '') || '/'
  return items.filter((item) => normalized === item.path || normalized.startsWith(item.path + '/'))
}
