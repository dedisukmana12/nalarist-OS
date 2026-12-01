import { useQuery, useQueryClient } from '@tanstack/react-query'
import { BookMarked, CalendarDays, Database, GraduationCap, RefreshCw, School, Trophy, UserCheck, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card } from '../../components/ui/ui'
import ModuleHub, { type ModuleHubItem } from '../../components/ui/ModuleHub'
import { useToast } from '../../components/ui/Toast'
import AcademicTab from './AcademicTab'
import CurriculumTab from './CurriculumTab'
import ClassTab from './ClassTab'
import TeacherTab from './TeacherTab'
import StudentTab from './StudentTab'
import BukuIndukTab from './BukuIndukTab'
import { invalidateMaster } from './MasterShared'
import type { MasterStats } from './types'

export default function DataMasterPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const canManage = boot.user.permissions.master.manage
  const canViewSensitive = boot.user.permissions.master.view_sensitive
  const statsQ = useQuery({ queryKey: ['master-stats'], queryFn: async () => (await apiFetch<MasterStats>('/master/stats')).data })
  const stats = statsQ.data

  function refreshAll() {
    invalidateMaster(qc)
    statsQ.refetch()
    toast('Data master dimuat ulang.', 'success')
  }

  const readOnlyNotice = !canManage
    ? <Card className="flex items-center justify-between gap-3 p-3 text-xs text-[var(--muted)]"><span>Mode baca: data pribadi siswa/guru dan seluruh operasi tulis hanya tersedia untuk Administrator.</span><Badge tone="info">Read-only</Badge></Card>
    : null
  const items: ModuleHubItem[] = [
    { id: 'periode', label: 'Tahun & Semester', description: 'Periode akademik aktif', icon: CalendarDays, content: <>{readOnlyNotice}<AcademicTab canManage={canManage} /></> },
    { id: 'jurusan', label: 'Jurusan', description: 'Program dan kompetensi keahlian', icon: School, content: <>{readOnlyNotice}<CurriculumTab resource="jurusan" canManage={canManage} /></> },
    { id: 'mapel', label: 'Mata Pelajaran', description: 'Daftar mapel dan pengelompokan', icon: BookMarked, badge: stats?.total_mapel, content: <>{readOnlyNotice}<CurriculumTab resource="mapel" canManage={canManage} /></> },
    { id: 'ekstra', label: 'Ekstrakurikuler', description: 'Kegiatan dan pembinaan siswa', icon: Trophy, content: <>{readOnlyNotice}<CurriculumTab resource="ekstra" canManage={canManage} /></> },
    { id: 'kelas', label: 'Kelas / Rombel', description: `Kelola ${boot.school.terminology.class.toLowerCase()} aktif`, icon: GraduationCap, badge: stats?.total_kelas, content: <>{readOnlyNotice}<ClassTab canManage={canManage} /></> },
    ...(canViewSensitive ? [
      { id: 'guru', label: boot.school.terminology.educator, description: 'Profil dan data pengajar', icon: UserCheck, badge: stats?.total_guru, content: <TeacherTab canManage={canManage} /> },
      { id: 'siswa', label: boot.school.terminology.student, description: 'Data peserta didik dan import', icon: Users, badge: stats?.total_siswa, content: <StudentTab canManage={canManage} /> },
      { id: 'buku-induk', label: 'Buku Induk', description: 'Riwayat dan identitas peserta didik', icon: Database, content: <BukuIndukTab canManage={canManage} /> },
    ] satisfies ModuleHubItem[] : []),
  ]

  return (
    <ModuleHub
      title="Data Master"
      description={`Pengelolaan akademik terpadu • ${boot.school.nama} • Periode ${stats?.period.tahun ?? '-'} / ${stats?.period.semester ?? '-'}`}
      items={items}
      actions={<Button size="sm" variant="outline" onClick={refreshAll} disabled={statsQ.isFetching}><RefreshCw size={13} className={statsQ.isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button>}
    />
  )
}
