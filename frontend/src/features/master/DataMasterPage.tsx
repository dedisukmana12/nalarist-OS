import { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { BookMarked, CalendarDays, Database, Download, GraduationCap, RefreshCw, School, Trophy, UserCheck, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, PageHeader } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import AcademicTab from './AcademicTab'
import CurriculumTab from './CurriculumTab'
import ClassTab from './ClassTab'
import TeacherTab from './TeacherTab'
import StudentTab from './StudentTab'
import BukuIndukTab from './BukuIndukTab'
import { invalidateMaster } from './MasterShared'
import type { MasterStats } from './types'

type MasterTab = 'periode' | 'jurusan' | 'mapel' | 'ekstra' | 'kelas' | 'guru' | 'siswa' | 'buku-induk'

export default function DataMasterPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const canManage = boot.user.permissions.master.manage
  const canViewSensitive = boot.user.permissions.master.view_sensitive
  const [tab, setTab] = useState<MasterTab>(canViewSensitive ? 'siswa' : 'kelas')
  const statsQ = useQuery({ queryKey: ['master-stats'], queryFn: async () => (await apiFetch<MasterStats>('/master/stats')).data })
  const stats = statsQ.data

  const tabs: Array<{ id: MasterTab; label: string; icon: React.ReactNode; sensitive?: boolean }> = [
    { id: 'periode', label: 'Tahun & Semester', icon: <CalendarDays size={14} /> },
    { id: 'jurusan', label: 'Jurusan', icon: <School size={14} /> },
    { id: 'mapel', label: 'Mata Pelajaran', icon: <BookMarked size={14} /> },
    { id: 'ekstra', label: 'Ekstrakurikuler', icon: <Trophy size={14} /> },
    { id: 'kelas', label: 'Kelas / Rombel', icon: <GraduationCap size={14} /> },
    { id: 'guru', label: boot.school.terminology.educator, icon: <UserCheck size={14} />, sensitive: true },
    { id: 'siswa', label: boot.school.terminology.student, icon: <Users size={14} />, sensitive: true },
    { id: 'buku-induk', label: 'Buku Induk', icon: <Database size={14} />, sensitive: true },
  ]
  const visibleTabs = tabs.filter((item) => !item.sensitive || canViewSensitive)

  function refreshAll() {
    invalidateMaster(qc)
    statsQ.refetch()
    toast('Data master dimuat ulang.', 'success')
  }

  return <div className="space-y-6">
    <PageHeader
      title={<span className="flex items-center gap-2"><Database size={20} className="text-teal-nos" /> Data Master Akademik</span>}
      description={<span>Pengelolaan akademik terpadu • {boot.school.nama} • Periode {stats?.period.tahun ?? '-'} / {stats?.period.semester ?? '-'}</span>}
      actions={<Button size="sm" variant="outline" onClick={refreshAll} disabled={statsQ.isFetching}><RefreshCw size={13} className={statsQ.isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button>}
    />
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      {[
        { label: `Total ${boot.school.terminology.student}`, value: stats?.total_siswa },
        { label: `Total ${boot.school.terminology.educator}`, value: stats?.total_guru },
        { label: `${boot.school.terminology.class} Aktif`, value: stats?.total_kelas },
        { label: 'Mata Pelajaran', value: stats?.total_mapel },
      ].map((item) => <Card key={item.label} className="p-4"><div className="text-xs font-semibold text-[var(--muted)]">{item.label}</div><div className="mt-1 text-2xl font-extrabold">{(item.value ?? 0).toLocaleString('id-ID')}</div></Card>)}
    </div>
    <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3">
      {visibleTabs.map((item) => <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>{item.icon}{item.label}</Button>)}
    </div>
    {!canManage && <Card className="flex items-center justify-between gap-3 p-3 text-xs text-[var(--muted)]"><span>Mode baca: data pribadi siswa/guru dan seluruh operasi tulis hanya tersedia untuk Administrator.</span><Badge tone="info">Read-only</Badge></Card>}
    {tab === 'periode' && <AcademicTab canManage={canManage} />}
    {tab === 'jurusan' && <CurriculumTab resource="jurusan" canManage={canManage} />}
    {tab === 'mapel' && <CurriculumTab resource="mapel" canManage={canManage} />}
    {tab === 'ekstra' && <CurriculumTab resource="ekstra" canManage={canManage} />}
    {tab === 'kelas' && <ClassTab canManage={canManage} />}
    {tab === 'guru' && canViewSensitive && <TeacherTab canManage={canManage} />}
    {tab === 'siswa' && canViewSensitive && <StudentTab canManage={canManage} />}
    {tab === 'buku-induk' && canViewSensitive && <BukuIndukTab canManage={canManage} />}
    <div className="flex items-center gap-2 text-xs text-[var(--muted)]"><Download size={13} /> Modul ini sepenuhnya terpisah dari controller klasik Datatahun/Datasiswa/Bukuinduk.</div>
  </div>
}
