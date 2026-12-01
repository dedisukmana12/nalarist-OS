import { useState } from 'react'
import { useQuery } from '@tanstack/react-query'
import { Award, CalendarDays, Clock, Printer, UserRoundCog, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, PageHeader } from '../../components/ui/ui'
import PegawaiTab from './PegawaiTab'
import PresensiTab from './PresensiTab'
import CutiTab from './CutiTab'
import SubstitusiTab from './SubstitusiTab'
import PkgTab from './PkgTab'
import RekapTab from './RekapTab'
import { SdmEmpty, SdmError } from './SdmShared'
import type { SdmOverview } from './types'

type Tab = 'presensi' | 'pegawai' | 'cuti' | 'substitusi' | 'pkg' | 'rekap'

export default function SdmPage({ boot }: { boot: BootstrapData }) {
  const manage = boot.user.permissions.sdm.manage
  const [tab, setTab] = useState<Tab>('presensi')
  const query = useQuery({ queryKey: ['sdm-overview'], queryFn: async () => (await apiFetch<SdmOverview>('/sdm/overview')).data })
  const tabs: Array<{ id: Tab; label: string; icon: React.ReactNode; allowed: boolean }> = [
    { id: 'presensi', label: 'Presensi Harian', icon: <Clock size={14} />, allowed: true },
    { id: 'pegawai', label: 'Profil Pegawai', icon: <Users size={14} />, allowed: manage },
    { id: 'cuti', label: 'Izin & Cuti', icon: <CalendarDays size={14} />, allowed: true },
    { id: 'substitusi', label: 'Substitusi & Piket', icon: <UserRoundCog size={14} />, allowed: true },
    { id: 'pkg', label: 'PKG & Diklat', icon: <Award size={14} />, allowed: true },
    { id: 'rekap', label: 'Rekap SDM', icon: <Printer size={14} />, allowed: manage },
  ]
  const stats = query.data?.stats
  return <div className="space-y-6">
    <PageHeader title="SDM & Presensi GTK" description={`Direktori pegawai, kehadiran, cuti, substitusi, dan pengembangan profesi • ${boot.school.nama}`} actions={<div className="flex items-center gap-2"><Badge tone={manage ? 'success' : 'info'}>{manage ? 'Mode pengelola' : 'Mode pegawai'}</Badge><Button size="sm" variant="outline" onClick={() => query.refetch()}>Muat ulang</Button></div>} />
    <SdmError error={query.error} />
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-5">{[
      ['Guru Aktif', stats?.total_guru ?? 0], ['Tendik Aktif', stats?.total_tendik ?? 0], ['Hadir Hari Ini', stats?.hadir_hari_ini ?? 0], ['Cuti Menunggu', stats?.cuti_menunggu ?? 0], ['Substitusi Hari Ini', stats?.sub_hari_ini ?? 0],
    ].map(([label, value]) => <Card key={String(label)} className="p-4"><div className="text-xs font-semibold text-[var(--muted)]">{label}</div><div className="mt-1 text-2xl font-extrabold">{value}</div></Card>)}</div>
    <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">{tabs.filter((item) => item.allowed).map((item) => <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>{item.icon}{item.label}</Button>)}</div>
    {query.isLoading ? <SdmEmpty title="Memuat data SDM…" /> : <>
      {tab === 'presensi' && <PresensiTab />}
      {tab === 'pegawai' && manage && <PegawaiTab />}
      {tab === 'cuti' && <CutiTab />}
      {tab === 'substitusi' && <SubstitusiTab />}
      {tab === 'pkg' && <PkgTab />}
      {tab === 'rekap' && manage && <RekapTab />}
    </>}
  </div>
}
