import { useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { BarChart3, CalendarClock, FolderKanban, LayoutDashboard, RefreshCw, Settings2, ShieldCheck } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Button, Card, Skeleton } from '../../components/ui/ui'
import ModuleHub from '../../components/ui/ModuleHub'
import type { CbtBank, CbtOptions, CbtOverview, CbtSchedule } from './types'
import { OverviewTab } from './OverviewTab'
import { SetupTab } from './SetupTab'
import { BankTab } from './BankTab'
import { ScheduleTab } from './ScheduleTab'
import { ExecutionTab } from './ExecutionTab'
import { ResultsTab } from './ResultsTab'

type CbtTab = 'overview' | 'setup' | 'banks' | 'schedules' | 'execution' | 'results'

export default function CbtPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const [searchParams] = useSearchParams()
  const [notice, setNotice] = useState<string | null>(null)
  const overviewQuery = useQuery({ queryKey: ['cbt-overview'], queryFn: async () => apiFetch<CbtOverview>('/cbt/overview?page=1&per_page=20') })
  const optionsQuery = useQuery({ queryKey: ['cbt-options'], queryFn: async () => apiFetch<CbtOptions>('/cbt/options') })
  const banksQuery = useQuery({ queryKey: ['cbt-banks', ''], queryFn: async () => apiFetch<CbtBank[]>('/cbt/banks') })
  const schedulesQuery = useQuery({ queryKey: ['cbt-schedules'], queryFn: async () => apiFetch<CbtSchedule[]>('/cbt/schedules') })
  const permissions = boot.user.permissions.cbt
  const tabs: Array<{ key: CbtTab; label: string; icon: typeof LayoutDashboard; visible: boolean }> = [
    { key: 'overview', label: 'Command Center', icon: LayoutDashboard, visible: true },
    { key: 'setup', label: 'Setup CBT', icon: Settings2, visible: permissions.manage },
    { key: 'banks', label: 'Bank & Soal', icon: FolderKanban, visible: permissions.teach },
    { key: 'schedules', label: 'Jadwal & Paket', icon: CalendarClock, visible: true },
    { key: 'execution', label: 'Pelaksanaan Live', icon: ShieldCheck, visible: permissions.proktor },
    { key: 'results', label: 'Hasil & Analisis', icon: BarChart3, visible: permissions.teach },
  ]
  const requestedTab = searchParams.get('tab')
  const tab = tabs.find((item) => item.key === requestedTab && item.visible)?.key ?? null

  if (overviewQuery.isLoading || optionsQuery.isLoading) {
    return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  }
  if (overviewQuery.error || !overviewQuery.data || optionsQuery.error || !optionsQuery.data) {
    return <Card className="mx-auto mt-10 max-w-md p-6 text-center"><div className="mb-1 font-bold text-red-600">Gagal memuat CBT Command Center</div><p className="mb-4 text-sm text-[var(--muted)]">{((overviewQuery.error || optionsQuery.error) as Error | null)?.message}</p><Button onClick={() => { overviewQuery.refetch(); optionsQuery.refetch() }}>Coba Lagi</Button></Card>
  }

  const overview = overviewQuery.data.data
  const options = optionsQuery.data.data
  const banks = banksQuery.data?.data ?? []
  const schedules = schedulesQuery.data?.data ?? []
  const refreshAll = () => {
    qc.invalidateQueries({ queryKey: ['cbt-overview'] })
    qc.invalidateQueries({ queryKey: ['cbt-options'] })
    qc.invalidateQueries({ queryKey: ['cbt-banks'] })
    qc.invalidateQueries({ queryKey: ['cbt-schedules'] })
  }
  const items = tabs.filter((item) => item.visible).map((item) => ({
    id: item.key,
    label: item.label,
    description: `Kelola ${item.label.toLowerCase()} CBT.`,
    icon: item.icon,
    badge: item.key === 'banks' ? banks.length : item.key === 'schedules' ? schedules.length : undefined,
    content: null,
  }))

  return (
    <div className="space-y-6">
      <ModuleHub
        title="CBT Command Center"
        description={`Bank soal, jadwal, pelaksanaan, hasil, dan administrasi ujian • ${boot.school.nama}`}
        items={items}
        actions={tab ? <Button size="sm" variant="outline" onClick={refreshAll} disabled={overviewQuery.isFetching}><RefreshCw size={14} className={overviewQuery.isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button> : undefined}
      />
      {tab && notice && <div role="status" className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-2 text-sm font-semibold text-emerald-700 dark:text-emerald-300">{notice}</div>}
      {tab === 'overview' && <OverviewTab boot={boot} overview={overview} onNotice={setNotice} />}
      {tab === 'setup' && permissions.manage && <SetupTab boot={boot} options={options} schedules={schedules} onNotice={setNotice} />}
      {tab === 'banks' && permissions.teach && <BankTab boot={boot} options={options} onNotice={setNotice} />}
      {tab === 'schedules' && <ScheduleTab boot={boot} options={options} banks={banks} onNotice={setNotice} />}
      {tab === 'execution' && permissions.proktor && <ExecutionTab boot={boot} options={options} schedules={schedules} onNotice={setNotice} />}
      {tab === 'results' && permissions.teach && <ResultsTab boot={boot} options={options} schedules={schedules} onNotice={setNotice} />}
    </div>
  )
}
