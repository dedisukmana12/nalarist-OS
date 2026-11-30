import { useState } from 'react'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { BarChart3, BookMarked, BookOpen, BookOpenCheck, CalendarDays, ClipboardList, Download, FileCheck2, FileText, Layers3, LayoutDashboard, RefreshCw, UsersRound } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, PageHeader, Skeleton } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import OverviewTab from './OverviewTab'
import DokumenTab from './DokumenTab'
import StrukturTab from './StrukturTab'
import KalenderEvaluasiTab from './KalenderEvaluasiTab'
import CpBankTab from './CpBankTab'
import PerangkatTab from './PerangkatTab'
import ProkerTab from './ProkerTab'
import BebanKerjaTab from './BebanKerjaTab'
import SupervisiMgmpTab from './SupervisiMgmpTab'
import PlenoLaporanTab from './PlenoLaporanTab'
import { QueryError, download } from './KurikulumShared'
import type { KurikulumOverview } from './types'

type Tab = 'ringkasan' | 'dokumen' | 'struktur' | 'kalender' | 'cp' | 'perangkat' | 'proker' | 'beban' | 'supervisi' | 'pleno'

export default function KurikulumPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient(); const { toast } = useToast(); const [tab, setTab] = useState<Tab>('ringkasan')
  const canManage = boot.user.permissions.kurikulum.manage; const canTeach = boot.user.permissions.kurikulum.teach
  const query = useQuery({ queryKey: ['kurikulum-overview'], queryFn: async () => (await apiFetch<KurikulumOverview>('/kurikulum/overview')).data })
  const data = query.data
  const tabs: Array<{ id: Tab; label: string; icon: React.ReactNode; allowed: boolean }> = [
    { id: 'ringkasan', label: 'Ringkasan', icon: <LayoutDashboard size={14} />, allowed: true },
    { id: 'dokumen', label: boot.school.terminology.curriculum_document, icon: <BookOpenCheck size={14} />, allowed: true },
    { id: 'struktur', label: 'Struktur & Kokurikuler', icon: <Layers3 size={14} />, allowed: true },
    { id: 'kalender', label: 'Kalender & Evaluasi', icon: <CalendarDays size={14} />, allowed: true },
    { id: 'cp', label: 'Bank CP', icon: <BookMarked size={14} />, allowed: true },
    { id: 'perangkat', label: 'Perangkat Ajar', icon: <FileCheck2 size={14} />, allowed: canTeach },
    { id: 'proker', label: 'Program Kerja', icon: <ClipboardList size={14} />, allowed: canManage },
    { id: 'beban', label: 'Beban Kerja & SK', icon: <BarChart3 size={14} />, allowed: canManage },
    { id: 'supervisi', label: `Supervisi & ${boot.school.terminology.supervision}`, icon: <UsersRound size={14} />, allowed: canTeach },
    { id: 'pleno', label: 'Pleno & Laporan', icon: <FileText size={14} />, allowed: canManage },
  ]
  const refresh = () => { qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }); toast('Data kurikulum dimuat ulang.', 'success') }
  if (query.isLoading) return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  if (query.error || !data) return <div className="space-y-4"><QueryError error={query.error} /><Button onClick={() => query.refetch()}>Coba Lagi</Button></div>
  return <div className="space-y-6">
    <PageHeader
      title={<span className="flex items-center gap-2"><BookOpen size={21} className="text-teal-nos" /> Kurikulum &amp; Perangkat Ajar</span>}
      description={<span>{boot.school.terminology.curriculum_document} ({data.dokumen.mode_naungan.toUpperCase()}) • {boot.school.nama}</span>}
      actions={<><Badge tone={canManage ? 'success' : 'info'}>{canManage ? 'Mode pengelola' : 'Mode guru'}</Badge><Button size="sm" variant="outline" onClick={() => download('/kurikulum/export-docx')}><Download size={13} /> Ekspor DOCX</Button><Button size="sm" variant="outline" onClick={refresh} disabled={query.isFetching}><RefreshCw size={13} /> Muat Ulang</Button></>}
    />
    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
      {[{ label: 'Progres Dokumen Induk', value: `${data.progress.bab_pct ?? 0}%`, note: `Discovery ${data.progress.discovery_pct ?? 0}%` }, { label: 'Perangkat Ajar', value: data.perangkat_stats.total ?? 0, note: `${data.perangkat_stats.disahkan ?? 0} disahkan` }, { label: 'Bank CP Resmi', value: data.cp_bank_count, note: 'BSKAP 046 & Pendis 9941' }, { label: 'Program Kerja', value: canManage ? data.proker_stats.total ?? 0 : '—', note: canManage ? `${data.proker_stats.selesai ?? 0} selesai` : 'Khusus pengelola' }].map((item) => <div key={item.label} className="rounded-xl border border-[var(--border)] bg-[var(--surface)] p-4"><div className="text-xs font-semibold text-[var(--muted)]">{item.label}</div><div className="mt-1 text-2xl font-extrabold">{item.value}</div><div className="mt-0.5 text-xs text-[var(--muted)]">{item.note}</div></div>)}
    </div>
    <div className="flex flex-wrap gap-2 border-b border-[var(--border)] pb-3 print-hidden">{tabs.filter((item) => item.allowed).map((item) => <Button key={item.id} size="sm" variant={tab === item.id ? 'primary' : 'outline'} onClick={() => setTab(item.id)}>{item.icon}{item.label}</Button>)}</div>
    {tab === 'ringkasan' && <OverviewTab data={data} canManage={canManage} onOpenPerangkat={() => setTab('perangkat')} />}
    {tab === 'dokumen' && <DokumenTab canManage={canManage} />}
    {tab === 'struktur' && <StrukturTab canManage={canManage} />}
    {tab === 'kalender' && <KalenderEvaluasiTab canManage={canManage} />}
    {tab === 'cp' && <CpBankTab canManage={canManage} />}
    {tab === 'perangkat' && canTeach && <PerangkatTab canManage={canManage} guruId={data.guru_id} />}
    {tab === 'proker' && canManage && <ProkerTab />}
    {tab === 'beban' && canManage && <BebanKerjaTab />}
    {tab === 'supervisi' && canTeach && <SupervisiMgmpTab canManage={canManage} guruId={data.guru_id} />}
    {tab === 'pleno' && canManage && <PlenoLaporanTab />}
    <div className="flex items-center gap-2 text-xs text-[var(--muted)]"><BookOpen size={13} /> Modul ini sepenuhnya terpisah dari controller/view AdminLTE Kurikulum; editor dan ekspor DOCX berjalan melalui API modular.</div>
  </div>
}
