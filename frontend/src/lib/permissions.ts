import type { BootstrapData, ModulePermission, PermissionModule } from '../types/api'

export const moduleFeatures: Record<PermissionModule, string | null> = {
  eksekutif: 'akademik',
  master: 'akademik',
  presensi: 'presensi',
  sdm: null,
  jadwal: 'elearning',
  elearning: 'elearning',
  kurikulum: 'wakamad',
  keuangan: 'keuangan',
  keuangan_institusi: 'keuangan',
  cbt: 'cbt',
  rapor: 'rapor',
  bk: 'akademik',
  kesiswaan: 'wakamad',
  perpustakaan: 'akademik',
  sarpras: 'wakamad',
  humas: 'wakamad',
  ai_studio: 'ai',
  operasional: 'akademik',
  webprofile: 'wakamad',
  settings: null,
  siswa: null,
  orangtua: null,
  users: null,
}

export const modulePaths: Record<PermissionModule, string> = {
  eksekutif: '/eksekutif',
  master: '/master',
  presensi: '/presensi',
  sdm: '/sdm',
  jadwal: '/elearning',
  elearning: '/elearning',
  kurikulum: '/kurikulum',
  keuangan: '/keuangan',
  keuangan_institusi: '/keuangan-institusi',
  cbt: '/cbt',
  rapor: '/rapor',
  bk: '/bk',
  kesiswaan: '/kesiswaan',
  perpustakaan: '/perpustakaan',
  sarpras: '/sarpras',
  humas: '/humas',
  ai_studio: '/ai-studio',
  operasional: '/operasional',
  webprofile: '/webprofile',
  settings: '/pengaturan',
  siswa: '/siswa',
  orangtua: '/orangtua',
  users: '/users',
}

export function canAccessModule(
  boot: BootstrapData,
  module: PermissionModule,
  ability: keyof ModulePermission = 'view',
): boolean {
  const permission = boot.user.permissions[module]
  const feature = moduleFeatures[module]
  const featureEnabled = feature === null || boot.tenant.features[feature] !== false
  return Boolean(permission?.[ability] && featureEnabled)
}

export function defaultModuleForBoot(boot: BootstrapData): PermissionModule | null {
  if (boot.user.role === 'siswa' && canAccessModule(boot, 'siswa')) return 'siswa'
  if (boot.user.role === 'orangtua' && canAccessModule(boot, 'orangtua')) return 'orangtua'
  const order: PermissionModule[] = [
    'eksekutif', 'ai_studio', 'presensi', 'sdm', 'elearning', 'keuangan', 'keuangan_institusi', 'kurikulum', 'master',
    'cbt', 'rapor', 'bk', 'kesiswaan', 'perpustakaan', 'sarpras', 'humas', 'operasional', 'webprofile', 'users', 'settings',
  ]
  return order.find((module) => canAccessModule(boot, module) || (module === 'keuangan' && canAccessModule(boot, module, 'kas_kelas'))) ?? null
}
