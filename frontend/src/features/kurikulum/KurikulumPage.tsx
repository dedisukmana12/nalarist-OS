import { Link, useSearchParams } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import {
  Award, BookMarked, FileCheck2, MonitorCheck, RefreshCw, SlidersHorizontal,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { cn } from '../../lib/utils'
import type { BootstrapData } from '../../types/api'
import { Button, Skeleton } from '../../components/ui/ui'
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
import { QueryError } from './KurikulumShared'
import type { KurikulumOverview } from './types'

type KurikulumTabId =
  | 'cp'
  | 'perangkat'
  | 'ringkasan'
  | 'dokumen'
  | 'struktur'
  | 'kalender'
  | 'supervisi'
  | 'proker'
  | 'beban'
  | 'pleno'

export default function KurikulumPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [searchParams, setSearchParams] = useSearchParams()

  const canManage = boot.user.permissions.kurikulum.manage
  const canTeach = boot.user.permissions.kurikulum.teach

  const query = useQuery({
    queryKey: ['kurikulum-overview'],
    queryFn: async () => (await apiFetch<KurikulumOverview>('/kurikulum/overview')).data,
  })
  const data = query.data

  const requestedTab = (searchParams.get('tab') as KurikulumTabId | null) ?? 'cp'
  const activeTab: KurikulumTabId = requestedTab

  const setTab = (tab: KurikulumTabId) => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.set('tab', tab)
      return next
    })
  }

  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['kurikulum-overview'] })
    qc.invalidateQueries({ queryKey: ['kurikulum-cp-bank'] })
    qc.invalidateQueries({ queryKey: ['kurikulum-perangkat'] })
    toast('Data kurikulum dimuat ulang.', 'success')
  }

  const adminTabs: Array<{ id: KurikulumTabId; label: string }> = [
    { id: 'ringkasan', label: 'Ringkasan Statistik' },
    { id: 'dokumen', label: boot.school.terminology.curriculum_document },
    { id: 'struktur', label: 'Struktur & Kokurikuler' },
    { id: 'kalender', label: 'Kalender & Evaluasi' },
    ...(canTeach ? [{ id: 'supervisi' as const, label: `Supervisi & ${boot.school.terminology.supervision}` }] : []),
    ...(canManage ? [
      { id: 'proker' as const, label: 'Program Kerja' },
      { id: 'beban' as const, label: 'Beban Kerja Guru' },
      { id: 'pleno' as const, label: 'Pleno, SKL & Laporan' },
    ] : []),
  ]

  const isAdminTab = adminTabs.some((t) => t.id === activeTab)

  const renderBody = () => {
    if (query.isLoading) {
      return (
        <div className="space-y-4">
          <Skeleton className="h-24" />
          <Skeleton className="h-72" />
        </div>
      )
    }
    if (!data) return <QueryError error={query.error} />
    switch (activeTab) {
      case 'cp': return <CpBankTab canManage={canManage} />
      case 'perangkat': return <PerangkatTab canManage={canManage} guruId={data.guru_id} />
      case 'dokumen': return <DokumenTab canManage={canManage} />
      case 'struktur': return <StrukturTab canManage={canManage} />
      case 'kalender': return <KalenderEvaluasiTab canManage={canManage} />
      case 'proker': return <ProkerTab />
      case 'beban': return <BebanKerjaTab />
      case 'supervisi': return <SupervisiMgmpTab canManage={canManage} guruId={data.guru_id} />
      case 'pleno': return <PlenoLaporanTab />
      case 'ringkasan':
      default:
        return <OverviewTab data={data} canManage={canManage} onOpenPerangkat={() => setTab('perangkat')} />
    }
  }

  return (
    <div className="mx-auto max-w-6xl space-y-5 px-4 py-5 sm:px-6">
      {/* Header tunggal yang tenang dan fokus pada pekerjaan guru */}
      <div className="flex flex-wrap items-center justify-between gap-3">
        <div>
          <h1 className="text-xl font-bold tracking-tight text-[var(--text)]">Kurikulum &amp; Alur Mengajar</h1>
          <p className="text-xs text-[var(--muted)]">
            Pilih Mapel → Ambil CP → Turunkan jadi TP → Susun Perangkat Ajar → Lanjut CBT &amp; Rapor
          </p>
        </div>
        <div className="flex flex-wrap items-center gap-2">
          <div className="flex items-center gap-1.5 rounded-lg border border-[var(--border)] bg-[var(--surface)] px-2.5 py-1.5 text-xs">
            <SlidersHorizontal size={13} className="text-[var(--muted)]" />
            <select
              aria-label="Administrasi Kurikulum"
              value={isAdminTab ? activeTab : ''}
              onChange={(e) => { if (e.target.value) setTab(e.target.value as KurikulumTabId) }}
              className="bg-transparent font-medium text-[var(--text)] outline-none"
            >
              <option value="">Administrasi Kurikulum…</option>
              {adminTabs.map((t) => (
                <option key={t.id} value={t.id}>{t.label}</option>
              ))}
            </select>
          </div>
          <Button size="sm" variant="outline" onClick={refresh} disabled={query.isFetching}>
            <RefreshCw size={13} className={query.isFetching ? 'animate-spin' : ''} /> Muat Ulang
          </Button>
        </div>
      </div>

      {/* Pipeline 4 Langkah Terintegrasi (tanpa panel kiri-kanan berlapis) */}
      <nav aria-label="Alur kerja guru" className="grid gap-2 sm:grid-cols-2 lg:grid-cols-4">
        <button
          type="button"
          onClick={() => setTab('cp')}
          className={cn(
            'flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition',
            activeTab === 'cp'
              ? 'border-teal-500 bg-teal-500/10 text-teal-800 dark:text-teal-200'
              : 'border-[var(--border)] bg-[var(--surface)] hover:border-teal-500/40',
          )}
        >
          <BookMarked size={18} className="shrink-0 text-teal-600 dark:text-teal-300" />
          <div className="min-w-0">
            <div className="text-xs font-bold">1. Bank CP → TP</div>
            <div className="truncate text-[11px] text-[var(--muted)]">CP per Mapel &amp; Fase</div>
          </div>
        </button>

        <button
          type="button"
          onClick={() => setTab('perangkat')}
          className={cn(
            'flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition',
            activeTab === 'perangkat'
              ? 'border-teal-500 bg-teal-500/10 text-teal-800 dark:text-teal-200'
              : 'border-[var(--border)] bg-[var(--surface)] hover:border-teal-500/40',
          )}
        >
          <FileCheck2 size={18} className="shrink-0 text-teal-600 dark:text-teal-300" />
          <div className="min-w-0">
            <div className="text-xs font-bold">2. Perangkat Ajar</div>
            <div className="truncate text-[11px] text-[var(--muted)]">ATP, Modul Ajar &amp; DOCX</div>
          </div>
        </button>

        <Link
          to="/cbt?tab=kisikisi"
          className="flex items-center gap-3 rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3.5 py-2.5 text-left transition hover:border-teal-500/40"
        >
          <MonitorCheck size={18} className="shrink-0 text-sky-600 dark:text-sky-300" />
          <div className="min-w-0">
            <div className="text-xs font-bold">3. Kisi-Kisi &amp; CBT</div>
            <div className="truncate text-[11px] text-[var(--muted)]">Soal terikat TP aktif</div>
          </div>
        </Link>

        <Link
          to="/rapor"
          className="flex items-center gap-3 rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3.5 py-2.5 text-left transition hover:border-teal-500/40"
        >
          <Award size={18} className="shrink-0 text-emerald-600 dark:text-emerald-300" />
          <div className="min-w-0">
            <div className="text-xs font-bold">4. Nilai &amp; Rapor</div>
            <div className="truncate text-[11px] text-[var(--muted)]">Penilaian per TP &amp; Cetak</div>
          </div>
        </Link>
      </nav>

      {/* Area Kerja Utama — penuh, bersih, tanpa panel samping */}
      <div>{renderBody()}</div>
    </div>
  )
}
