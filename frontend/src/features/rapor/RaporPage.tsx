import { useEffect, useState } from 'react'
import { useSearchParams } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { Award, BookOpen, Layers, LayoutDashboard, Printer, RefreshCw, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Button, Card, Skeleton } from '../../components/ui/ui'
import ModuleHub from '../../components/ui/ModuleHub'
import type { RaporOptions, RaporOverview } from './types'
import { OverviewTab } from './RaporOverviewTab'
import { NilaiKmTab } from './NilaiKmTab'
import { ProjekP5Tab } from './ProjekP5Tab'
import { WaliKelasTab } from './WaliKelasTab'
import { K2013Tab } from './K2013Tab'
import { CetakEksporTab } from './CetakEksporTab'
import NarasiTab from './NarasiTab'

type RaporTab = 'overview' | 'nilai' | 'projek' | 'wali' | 'k13' | 'cetak' | 'narasi'
export default function RaporPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient(); const [searchParams] = useSearchParams()
  const [page, setPage] = useState(1); const [searchInput, setSearchInput] = useState(''); const [search, setSearch] = useState('')
  useEffect(() => { const timer = window.setTimeout(() => { setSearch(searchInput); setPage(1) }, 300); return () => window.clearTimeout(timer) }, [searchInput])
  const overviewQuery = useQuery({ queryKey: ['rapor-overview', page, search], queryFn: async () => apiFetch<RaporOverview>(`/rapor/overview?page=${page}&per_page=20&search=${encodeURIComponent(search)}`) })
  const optionsQuery = useQuery({ queryKey: ['rapor-options'], queryFn: async () => apiFetch<RaporOptions>('/rapor/options') })
  const permissions = boot.user.permissions.rapor
  const tabs: Array<{ key: RaporTab; label: string; icon: typeof LayoutDashboard; visible: boolean }> = [
    { key: 'overview', label: 'Command Center', icon: LayoutDashboard, visible: true },
    { key: 'nilai', label: 'Nilai KM & KKTP', icon: Award, visible: permissions.teach },
    { key: 'projek', label: 'Projek P5 / 8DPL', icon: Layers, visible: permissions.teach },
    { key: 'wali', label: 'Wali Kelas', icon: Users, visible: permissions.wali },
    { key: 'k13', label: 'Arsip K-2013', icon: BookOpen, visible: permissions.teach },
    { key: 'cetak', label: 'Cetak & Ekspor', icon: Printer, visible: true },
    { key: 'narasi', label: boot.school.terminology.narrative_report ?? 'Rapor Narasi', icon: BookOpen, visible: Boolean(boot.school.terminology.narrative_report) },
  ]
  const requestedTab = searchParams.get('tab')
  const tab = tabs.find((item) => item.key === requestedTab && item.visible)?.key ?? null
  if (overviewQuery.isLoading || optionsQuery.isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (overviewQuery.error || optionsQuery.error || !overviewQuery.data || !optionsQuery.data) return <Card className="mx-auto mt-10 max-w-md p-6 text-center"><div className="mb-1 font-bold text-red-600">Gagal memuat modul rapor</div><p className="mb-4 text-sm text-[var(--muted)]">{((overviewQuery.error || optionsQuery.error) as Error | null)?.message}</p><Button onClick={() => { overviewQuery.refetch(); optionsQuery.refetch() }}>Coba Lagi</Button></Card>
  const refresh = () => { qc.invalidateQueries({ queryKey: ['rapor-overview'] }); qc.invalidateQueries({ queryKey: ['rapor-options'] }); qc.invalidateQueries({ queryKey: ['rapor-grid'] }); qc.invalidateQueries({ queryKey: ['rapor-projects'] }); qc.invalidateQueries({ queryKey: ['rapor-wali-grid'] }); qc.invalidateQueries({ queryKey: ['rapor-k13-grid'] }) }
  const items = tabs.filter((item) => item.visible).map((item) => ({
    id: item.key, label: item.label, description: `Buka ${item.label.toLowerCase()} rapor.`,
    icon: item.icon, content: null,
  }))
  return <div className="space-y-6"><ModuleHub title="Penilaian & Rapor Lengkap" description={`Kurikulum, penilaian, wali kelas, cetak, dan ${boot.school.terminology.report_export} • ${boot.school.nama}`} items={items} actions={tab ? <Button size="sm" variant="outline" onClick={refresh} disabled={overviewQuery.isFetching}><RefreshCw size={14} className={overviewQuery.isFetching ? 'animate-spin' : ''} /> Muat Ulang</Button> : undefined} />{tab === 'overview' && <OverviewTab boot={boot} data={overviewQuery.data.data} page={page} totalPages={overviewQuery.data.meta.total_pages ?? 1} search={searchInput} onSearch={setSearchInput} onPageChange={setPage} />}{tab === 'nilai' && permissions.teach && <NilaiKmTab boot={boot} options={optionsQuery.data.data} />}{tab === 'projek' && permissions.teach && <ProjekP5Tab boot={boot} options={optionsQuery.data.data} />}{tab === 'wali' && permissions.wali && <WaliKelasTab boot={boot} options={optionsQuery.data.data} />}{tab === 'k13' && permissions.teach && <K2013Tab boot={boot} options={optionsQuery.data.data} />}{tab === 'cetak' && <CetakEksporTab options={optionsQuery.data.data} reportLabel={boot.school.terminology.report_export} />}{tab === 'narasi' && boot.school.terminology.narrative_report && <NarasiTab />}</div>
}
