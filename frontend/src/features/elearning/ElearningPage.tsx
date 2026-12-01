import { useQuery, useQueryClient } from '@tanstack/react-query'
import { BarChart3, BookOpenCheck, CalendarRange, ClipboardCheck, NotebookPen, RefreshCw, Settings2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Skeleton } from '../../components/ui/ui'
import ModuleHub, { type ModuleHubItem } from '../../components/ui/ModuleHub'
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

export default function ElearningPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const canViewSchedule = boot.user.permissions.jadwal.view
  const canManageSchedule = boot.user.permissions.jadwal.manage
  const canTeach = boot.user.permissions.elearning.teach
  const jadwalQuery = useQuery({ queryKey: ['jadwal-overview'], queryFn: async () => (await apiFetch<JadwalOverview>('/jadwal/overview')).data, enabled: canViewSchedule })
  const elearningQuery = useQuery({ queryKey: ['elearning-overview'], queryFn: async () => (await apiFetch<ElearningOverview>('/elearning/overview')).data, enabled: canTeach })

  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['jadwal-overview'] })
    qc.invalidateQueries({ queryKey: ['elearning-overview'] })
    toast('Data E-Learning & Jadwal dimuat ulang.', 'success')
  }
  const scheduleContent = (node: React.ReactNode) => jadwalQuery.isLoading
    ? <div className="space-y-3"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
    : jadwalQuery.error ? <QueryError error={jadwalQuery.error} /> : node
  const elearningContent = (node: React.ReactNode) => elearningQuery.isLoading
    ? <div className="space-y-3"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
    : elearningQuery.error ? <QueryError error={elearningQuery.error} /> : node

  const items: ModuleHubItem[] = [
    ...(canViewSchedule ? [
      { id: 'jadwal', label: 'Jadwal Pelajaran', description: 'Lihat dan kelola jadwal KBM', icon: CalendarRange, content: scheduleContent(jadwalQuery.data ? <ScheduleTab data={jadwalQuery.data} /> : null) },
    ] : []),
    ...(canManageSchedule ? [
      { id: 'generator', label: 'Generator Otomatis', description: 'Susun jadwal tanpa bentrok', icon: Settings2, content: scheduleContent(jadwalQuery.data ? <GeneratorTab data={jadwalQuery.data} /> : null) },
    ] : []),
    ...(canTeach ? [
      { id: 'materi', label: 'Materi & Tugas', description: 'Buat dan kelola bahan pembelajaran', icon: BookOpenCheck, badge: elearningQuery.data?.stats.total_materi, content: elearningContent(elearningQuery.data ? <MaterialsTab options={elearningQuery.data} /> : null) },
      { id: 'pengumpulan', label: 'Pengumpulan & Nilai', description: 'Tinjau pekerjaan dan hasil belajar', icon: ClipboardCheck, badge: elearningQuery.data?.stats.total_tugas, content: elearningContent(elearningQuery.data ? <SubmissionsTab options={elearningQuery.data} /> : null) },
      { id: 'rekap', label: 'Rekap E-Learning', description: 'Ringkasan aktivitas pembelajaran', icon: BarChart3, content: elearningContent(elearningQuery.data ? <RecapTab options={elearningQuery.data} /> : null) },
      { id: 'catatan', label: 'Catatan Guru / Wali', description: 'Catatan kelas dan tindak lanjut', icon: NotebookPen, content: elearningContent(elearningQuery.data ? <NotesTab options={elearningQuery.data} /> : null) },
    ] : []),
  ]

  return (
    <ModuleHub
      title="E-Learning & Jadwal"
      description={`Jadwal KBM, materi, tugas, nilai, dan catatan • ${boot.school.nama}`}
      items={items}
      actions={<><Badge tone={canManageSchedule ? 'success' : 'info'}>{canManageSchedule ? 'Mode pengelola' : 'Mode guru'}</Badge><Button size="sm" variant="outline" onClick={refresh}><RefreshCw size={13} /> Muat Ulang</Button></>}
    />
  )
}
