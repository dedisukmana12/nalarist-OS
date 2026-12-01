import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useSearchParams } from 'react-router-dom'
import { BarChart3, BookMarked, BookOpen, BookOpenCheck, CalendarDays, ClipboardList, Download, FileCheck2, FileText, Layers3, LayoutDashboard, RefreshCw, UsersRound } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Skeleton } from '../../components/ui/ui'
import ModuleHub, { type ModuleHubItem } from '../../components/ui/ModuleHub'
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

export default function KurikulumPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [, setSearchParams] = useSearchParams()
  const canManage = boot.user.permissions.kurikulum.manage
  const canTeach = boot.user.permissions.kurikulum.teach
  const query = useQuery({ queryKey: ['kurikulum-overview'], queryFn: async () => (await apiFetch<KurikulumOverview>('/kurikulum/overview')).data })
  const data = query.data

  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['kurikulum-overview'] })
    toast('Data kurikulum dimuat ulang.', 'success')
  }
  const openPerangkat = () => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.set('tab', 'perangkat')
      return next
    })
  }
  const content = (node: React.ReactNode) => query.isLoading
    ? <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
    : query.error || !data ? <><QueryError error={query.error} /><Button onClick={() => query.refetch()}>Coba Lagi</Button></> : node

  const items: ModuleHubItem[] = [
    { id: 'ringkasan', label: 'Ringkasan', description: 'Status dokumen dan program kurikulum', icon: LayoutDashboard, content: content(data ? <OverviewTab data={data} canManage={canManage} onOpenPerangkat={openPerangkat} /> : null) },
    { id: 'dokumen', label: boot.school.terminology.curriculum_document, description: 'Dokumen kurikulum satuan pendidikan', icon: BookOpenCheck, content: content(<DokumenTab canManage={canManage} />) },
    { id: 'struktur', label: 'Struktur & Kokurikuler', description: 'Struktur pembelajaran dan penguatan karakter', icon: Layers3, content: content(<StrukturTab canManage={canManage} />) },
    { id: 'kalender', label: 'Kalender & Evaluasi', description: 'Kalender akademik dan evaluasi', icon: CalendarDays, content: content(<KalenderEvaluasiTab canManage={canManage} />) },
    { id: 'cp', label: 'Bank CP', description: 'Capaian pembelajaran dan referensi resmi', icon: BookMarked, badge: data?.cp_bank_count, content: content(<CpBankTab canManage={canManage} />) },
    ...(canTeach ? [
      { id: 'perangkat', label: 'Perangkat Ajar', description: 'Perencanaan dan perangkat pembelajaran', icon: FileCheck2, badge: data?.perangkat_stats.total, content: content(data ? <PerangkatTab canManage={canManage} guruId={data.guru_id} /> : null) },
      { id: 'supervisi', label: `Supervisi & ${boot.school.terminology.supervision}`, description: 'Supervisi pembelajaran dan MGMP', icon: UsersRound, content: content(data ? <SupervisiMgmpTab canManage={canManage} guruId={data.guru_id} /> : null) },
    ] : []),
    ...(canManage ? [
      { id: 'proker', label: 'Program Kerja', description: 'Rencana dan pemantauan program kerja', icon: ClipboardList, badge: data?.proker_stats.total, content: content(<ProkerTab />) },
      { id: 'beban', label: 'Beban Kerja & SK', description: 'Distribusi tugas dan surat keputusan', icon: BarChart3, content: content(<BebanKerjaTab />) },
      { id: 'pleno', label: 'Pleno & Laporan', description: 'Dokumen pleno dan laporan kurikulum', icon: FileText, content: content(<PlenoLaporanTab />) },
    ] : []),
  ]

  return (
    <ModuleHub
      title="Kurikulum & Perangkat Ajar"
      description={`${boot.school.terminology.curriculum_document} • ${boot.school.nama}`}
      items={items}
      actions={<><Badge tone={canManage ? 'success' : 'info'}>{canManage ? 'Mode pengelola' : 'Mode guru'}</Badge><Button size="sm" variant="outline" onClick={() => download('/kurikulum/export-docx')}><Download size={13} /> Ekspor DOCX</Button><Button size="sm" variant="outline" onClick={refresh} disabled={query.isFetching}><RefreshCw size={13} /> Muat Ulang</Button></>}
    />
  )
}
