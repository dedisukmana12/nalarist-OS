import { useQuery } from '@tanstack/react-query'
import { Award, CalendarDays, Clock, Printer, UserRoundCog, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Skeleton } from '../../components/ui/ui'
import ModuleHub, { type ModuleHubItem } from '../../components/ui/ModuleHub'
import PegawaiTab from './PegawaiTab'
import PresensiTab from './PresensiTab'
import CutiTab from './CutiTab'
import SubstitusiTab from './SubstitusiTab'
import PkgTab from './PkgTab'
import RekapTab from './RekapTab'
import { SdmError } from './SdmShared'
import type { SdmOverview } from './types'

export default function SdmPage({ boot }: { boot: BootstrapData }) {
  const manage = boot.user.permissions.sdm.manage
  const query = useQuery({ queryKey: ['sdm-overview'], queryFn: async () => (await apiFetch<SdmOverview>('/sdm/overview')).data })
  const stats = query.data?.stats

  const content = (node: React.ReactNode) => query.isLoading
    ? <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
    : <><SdmError error={query.error} />{node}</>

  const items: ModuleHubItem[] = [
    { id: 'presensi', label: 'Presensi Harian', description: 'Kehadiran dan aktivitas hari ini', icon: Clock, badge: stats?.hadir_hari_ini, content: content(<PresensiTab />) },
    ...(manage ? [{ id: 'pegawai', label: 'Direktori GTK', description: 'Data guru, tendik, akun, dan tugas akademik', icon: Users, badge: stats ? stats.total_guru + stats.total_tendik : undefined, content: content(<PegawaiTab />) }] : []),
    { id: 'cuti', label: 'Izin & Cuti', description: 'Permohonan, persetujuan, dan status cuti', icon: CalendarDays, badge: stats?.cuti_menunggu, content: content(<CutiTab />) },
    { id: 'substitusi', label: 'Substitusi & Piket', description: 'Pengganti mengajar dan jadwal piket', icon: UserRoundCog, badge: stats?.sub_hari_ini, content: content(<SubstitusiTab />) },
    { id: 'pkg', label: 'PKG & Diklat', description: 'Pengembangan profesi dan pelatihan', icon: Award, content: content(<PkgTab />) },
    ...(manage ? [{ id: 'rekap', label: 'Rekap SDM', description: 'Rekapitulasi data dan laporan SDM', icon: Printer, content: content(<RekapTab />) }] : []),
  ]

  return (
    <ModuleHub
      title="SDM & Presensi GTK"
      description={`Direktori pegawai, kehadiran, cuti, substitusi, dan pengembangan profesi • ${boot.school.nama}`}
      items={items}
      actions={<div className="flex items-center gap-2"><Badge tone={manage ? 'success' : 'info'}>{manage ? 'Mode pengelola' : 'Mode pegawai'}</Badge><Button size="sm" variant="outline" onClick={() => query.refetch()}>Muat ulang</Button></div>}
    />
  )
}
