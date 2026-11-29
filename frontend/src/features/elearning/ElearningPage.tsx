import { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { BarChart3, BookOpenCheck, CalendarRange, ClipboardCheck, NotebookPen, RefreshCw, Settings2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, PageHeader, Skeleton } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import ScheduleTab from './ScheduleTab'
import GeneratorTab from './GeneratorTab'
import MaterialsTab from './MaterialsTab'
import SubmissionsTab from './SubmissionsTab'
import RecapTab from './RecapTab'
import NotesTab from './NotesTab'
import { QueryError } from './ElearningShared'
import type { BootstrapData } from '../../types/api'
import type { ElearningOverview, JadwalOverview } from './types'

type Tab = 'jadwal' | 'generator' | 'materi' | 'pengumpulan' | 'rekap' | 'catatan'

export default function ElearningPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const canViewSchedule = boot.user.permissions.jadwal.view
  const canManageSchedule = boot.user.permissions.jadwal.manage
  const canTeach = boot.user.permissions.elearning.teach
  const [tab, setTab] = useState<Tab>(canManageSchedule ? 'jadwal' : 'materi')
  const jadwalQuery = useQuery({ queryKey: ['jadwal-overview'], queryFn: async () => (await apiFetch<JadwalOverview>('/jadwal/overview')).data, enabled: canViewSchedule })
  const elearningQuery = useQuery({ queryKey: ['elearning-overview'], queryFn: async () => (await apiFetch<ElearningOverview>('/elearning/overview')).data, enabled: canTeach })
  const tabs: Array<{ id: Tab; label: string; icon: React.ReactNode; allowed: boolean }> = [
    { id: 'jadwal', label: 'Jadwal Pelajaran', icon: <CalendarRange size={14} />, allowed: canViewSchedule },
    { id: 'generator', label: 'Generator Otomatis', icon: <Settings2 size={14} />, allowed: canManageSchedule },
    { id: 'materi', label: 'Materi & Tugas', icon: <BookOpenCheck size={14} />, allowed: canTeach },
    { id: 'pengumpulan', label: 'Pengumpulan & Nilai', icon: <ClipboardCheck size={14} />, allowed: canTeach },
    { id: 'rekap', label: 'Rekap E-Learning', icon: <BarChart3 size={14} />, allowed: canTeach },
    { id: 'catatan', label: 'Catatan Guru / Wali', icon: <NotebookPen size={14} />, allowed: canTeach },
  ]
  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['jadwal-overview'] })
    qc.invalidateQueries({ queryKey: ['elearning-overview'] })
    toast('Data E-Learning & Jadwal dimuat ulang.', 'success')
  }
  const loading = (tab === 'jadwal' || tab === 'generator') ? jadwalQuery.isLoading : elearningQuery.isLoading
  const error = (tab === 'jadwal' || tab === 'generator') ? jadwalQuery.error : elearningQuery.error

  return <div className="space-y-6">
    <PageHeader
      title={<span className="flex items-center gap-2"><BookOpenCheck size={21} className="text-teal-nos" /> E-Learning &amp; Penjadwalan</span>}
      description={<span>Jadwal KBM, generator anti-bentrok, materi, tugas, nilai, dan catatan • {boot.school.nama}</span>}
      actions={<><Badge tone={canManageSchedule ? 'success' : 'info'}>{canManageSchedule ? 'Mode pengelola' : 'Mode guru'}</Badge><Button size="sm" variant="outline" onClick={refresh}><RefreshCw size={13} /> Muat Ulang</Button></>}
    />
    {elearningQuery.data && <div className="grid gap-3 sm:grid-cols-3">
      <div className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs font-semibold text-[var(--muted)]">Total Materi</div><div className="mt-1 text-2xl font-extrabold">{elearningQuery.data.stats.total_materi}</div></div>
      <div className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs font-semibold text-[var(--muted)]">Total Tugas</div><div className="mt-1 text-2xl font-extrabold">{elearningQuery.data.stats.total_tugas}</div></div>
      <div className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs font-semibold text-[var(--muted)]">Periode Aktif</div><div className="mt-1 text-sm font-extrabold">{elearningQuery.data.period.tahun || '-'} • Semester {elearningQuery.data.period.semester || '-'}</div></div>
    </div>}
    <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3 print-hidden">{tabs.filter((item) => item.allowed).map((item) => <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>{item.icon}{item.label}</Button>)}</div>
    {loading ? <div className="space-y-3"><Skeleton className="h-24" /><Skeleton className="h-64" /></div> : error ? <QueryError error={error} /> : <>
      {(tab === 'jadwal' || tab === 'generator') && jadwalQuery.data && (tab === 'jadwal' ? <ScheduleTab data={jadwalQuery.data} /> : <GeneratorTab data={jadwalQuery.data} />)}
      {tab === 'materi' && elearningQuery.data && <MaterialsTab options={elearningQuery.data} />}
      {tab === 'pengumpulan' && elearningQuery.data && <SubmissionsTab options={elearningQuery.data} />}
      {tab === 'rekap' && elearningQuery.data && <RecapTab options={elearningQuery.data} />}
      {tab === 'catatan' && elearningQuery.data && <NotesTab options={elearningQuery.data} />}
    </>}
    <div className="flex items-center gap-2 text-xs text-[var(--muted)]"><CalendarRange size={13} /> Modul ini terpisah penuh dari controller AdminLTE Jadwalgenerator, Kelasjadwal, Kelasmateri, dan modul e-learning klasik lainnya.</div>
  </div>
}
