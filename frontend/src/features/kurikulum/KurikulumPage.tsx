import { useMemo, useState, type FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import {
  ArrowRight, Award, BarChart3, BookMarked, BookOpen, BookOpenCheck,
  CalendarDays, CheckCircle2, ClipboardList, Download, FileCheck2, FileText,
  Layers3, LayoutDashboard, MonitorCheck, RefreshCw, Send, ShieldCheck,
  Sparkles, UsersRound,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { cn } from '../../lib/utils'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Skeleton } from '../../components/ui/ui'
import { TriPanelWorkspace } from '../../components/ui/TriPanelWorkspace'
import { useToast } from '../../components/ui/Toast'
import { canAccessModule } from '../../app/permissions'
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

type KurikulumTabId =
  | 'ringkasan'
  | 'cp'
  | 'perangkat'
  | 'dokumen'
  | 'struktur'
  | 'kalender'
  | 'supervisi'
  | 'proker'
  | 'beban'
  | 'pleno'

interface PedagogicalStage {
  num: number
  label: string
  hint: string
  tab?: KurikulumTabId
  externalPath?: string
}

const PEDAGOGICAL_13_STAGES: PedagogicalStage[] = [
  { num: 1, label: 'CP Kanonik', hint: 'Kepka BSKAP 046/2025 / Kemenag', tab: 'cp' },
  { num: 2, label: 'TP & ATP', hint: 'Bebas lintas elemen CP', tab: 'perangkat' },
  { num: 3, label: 'PROTA & PROMES', hint: 'Validasi minggu efektif & JP', tab: 'perangkat' },
  { num: 4, label: 'Modul Ajar / RPM', hint: 'Memahami → Mengaplikasi → Merefleksi', tab: 'perangkat' },
  { num: 5, label: 'Tugas Formatif', hint: 'Asesmen proses kelas', externalPath: '/elearning' },
  { num: 6, label: 'LKPD Diferensiasi', hint: 'Awal, Siap, & Mahir', tab: 'perangkat' },
  { num: 7, label: 'Rubrik KKTP', hint: 'Tanpa KKM tunggal kaku', tab: 'perangkat' },
  { num: 8, label: 'Kisi-Kisi Asesmen', hint: 'Terikat tp_id & Rubrik', externalPath: '/cbt?tab=kisikisi' },
  { num: 9, label: 'Bank Soal CBT', hint: 'LOTS/MOTS/HOTS', externalPath: '/cbt?tab=banks' },
  { num: 10, label: 'Nilai Formatif/Sumatif', hint: 'Objektif & esai HITL', externalPath: '/rapor' },
  { num: 11, label: 'Remedial Terarah', hint: 'Scaffolding indikator gagal', externalPath: '/rapor' },
  { num: 12, label: 'Leger Rombel', hint: 'Graceful Unlock 24 jam', externalPath: '/rapor' },
  { num: 13, label: 'Rapor / RDM', hint: 'Narasi capaian tanpa ranking', externalPath: '/rapor' },
]

const PHASES = ['Fase A (Kls 1–2)', 'Fase B (Kls 3–4)', 'Fase C (Kls 5–6)', 'Fase D (SMP/MTs)', 'Fase E (Kls 10)', 'Fase F (Kls 11–12)']

export default function KurikulumPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const navigate = useNavigate()
  const { toast } = useToast()
  const [searchParams, setSearchParams] = useSearchParams()
  const [selectedPhase, setSelectedPhase] = useState(() => {
    const j = (boot.school.jenjang || '').toLowerCase()
    if (j.includes('sd') || j.includes('mi')) return PHASES[0]
    if (j.includes('smp') || j.includes('mts')) return PHASES[3]
    return PHASES[4]
  })
  const [activeStageNum, setActiveStageNum] = useState<number>(1)
  const [aiPrompt, setAiPrompt] = useState('')

  const canManage = boot.user.permissions.kurikulum.manage
  const canTeach = boot.user.permissions.kurikulum.teach
  const canAi = canAccessModule(boot, 'ai_studio')
  const canHitlApprove = Boolean(boot.user.permissions.ai_studio?.hitl_approve ?? canTeach)
  const isKemenag = (boot.school.network_preset || '').toLowerCase().includes('kemenag')
    || (boot.school.network_preset || '').toLowerCase().includes('madrasah')

  const query = useQuery({
    queryKey: ['kurikulum-overview'],
    queryFn: async () => (await apiFetch<KurikulumOverview>('/kurikulum/overview')).data,
  })
  const data = query.data

  const requestedTab = (searchParams.get('tab') as KurikulumTabId | null) ?? 'ringkasan'
  const activeTab: KurikulumTabId = requestedTab

  const setTab = (tab: KurikulumTabId, stageNum?: number) => {
    if (stageNum) setActiveStageNum(stageNum)
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.set('tab', tab)
      return next
    })
  }

  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['kurikulum-overview'] })
    toast('Data kurikulum dimuat ulang.', 'success')
  }

  const governanceTabs = useMemo(() => {
    const list: Array<{ id: KurikulumTabId; label: string; icon: typeof LayoutDashboard; badge?: number }> = [
      { id: 'ringkasan', label: 'Ringkasan', icon: LayoutDashboard },
      { id: 'dokumen', label: boot.school.terminology.curriculum_document, icon: BookOpenCheck },
      { id: 'struktur', label: 'Struktur & Kokurikuler', icon: Layers3 },
      { id: 'kalender', label: 'Kalender & Evaluasi', icon: CalendarDays },
      ...(canTeach ? [
        { id: 'supervisi' as const, label: `Supervisi & ${boot.school.terminology.supervision}`, icon: UsersRound },
      ] : []),
      ...(canManage ? [
        { id: 'proker' as const, label: 'Program Kerja', icon: ClipboardList, badge: data?.proker_stats.total },
        { id: 'beban' as const, label: 'Beban Kerja & SK (24 JTM)', icon: BarChart3 },
        { id: 'pleno' as const, label: 'Pleno & Laporan', icon: FileText },
      ] : []),
    ]
    return list
  }, [boot.school.terminology.curriculum_document, boot.school.terminology.supervision, canManage, canTeach, data?.proker_stats.total])

  const renderTabBody = () => {
    if (query.isLoading) {
      return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
    }
    if (query.error || !data) {
      return <><QueryError error={query.error} /><Button onClick={() => query.refetch()}>Coba Lagi</Button></>
    }

    switch (activeTab) {
      case 'cp':
        // Kepka BSKAP 046/2025: Canonical CP text is strictly read-only.
        return <CpBankTab canManage={false} />
      case 'perangkat':
        return canTeach ? <PerangkatTab canManage={canManage} guruId={data.guru_id} /> : <OverviewTab data={data} canManage={canManage} onOpenPerangkat={() => setTab('perangkat', 2)} />
      case 'dokumen':
        return <DokumenTab canManage={canManage} />
      case 'struktur':
        return <StrukturTab canManage={canManage} />
      case 'kalender':
        return <KalenderEvaluasiTab canManage={canManage} />
      case 'supervisi':
        return canTeach ? <SupervisiMgmpTab canManage={canManage} guruId={data.guru_id} /> : null
      case 'proker':
        return canManage ? <ProkerTab /> : null
      case 'beban':
        return canManage ? <BebanKerjaTab /> : null
      case 'pleno':
        return canManage ? <PlenoLaporanTab /> : null
      case 'ringkasan':
      default:
        return <OverviewTab data={data} canManage={canManage} onOpenPerangkat={() => setTab('perangkat', 2)} />
    }
  }

  const handleAiSubmit = (e: FormEvent) => {
    e.preventDefault()
    const raw = aiPrompt.trim()
    const stage = PEDAGOGICAL_13_STAGES.find((s) => s.num === activeStageNum)
    const regulatorContext = isKemenag
      ? 'Mode Kemenag (KMA 1503/2025, Panca Cinta, P5RA)'
      : 'Mode Kemendikdasmen (Permendikdasmen 13/2025, Deep Learning, 8 Dimensi Profil Lulusan)'
    const promptWithContext = raw
      ? `[${regulatorContext} | ${selectedPhase} | Tahap ${stage?.num ?? 1}: ${stage?.label ?? 'Perangkat Ajar'}] ${raw}`
      : `[${regulatorContext} | ${selectedPhase}] Bantu saya menyusun draf ${stage?.label ?? 'Modul Ajar'} (status DRAFT untuk verifikasi guru).`
    try { sessionStorage.setItem('nos.pendingAiPrompt', promptWithContext) } catch { /* ignore */ }
    navigate('/ai-studio')
  }

  return (
    <TriPanelWorkspace
      leftTitle="Rantai 13 Tahap & Kurikulum"
      rightTitle="Studio Dokumen & Kepatuhan"
      leftCollapsedIcons={
        <>
          {PEDAGOGICAL_13_STAGES.map((stage) => {
            const isActive = stage.tab === activeTab && activeStageNum === stage.num
            const cls = cn(
              'flex h-7 w-7 cursor-pointer items-center justify-center rounded-full text-[10px] font-bold transition',
              isActive
                ? 'bg-teal-nos text-white'
                : 'bg-black/[0.05] text-[var(--muted)] hover:bg-teal-500/15 hover:text-teal-700 dark:bg-white/[0.08] dark:hover:text-teal-300',
            )
            return stage.externalPath ? (
              <Link key={`rail-${stage.num}`} to={stage.externalPath} title={`${stage.num}. ${stage.label}`} className={cls}>
                {stage.num}
              </Link>
            ) : (
              <button
                key={`rail-${stage.num}`}
                type="button"
                disabled={stage.tab === 'perangkat' && !canTeach}
                onClick={() => stage.tab && setTab(stage.tab, stage.num)}
                title={`${stage.num}. ${stage.label}`}
                className={cls}
              >
                {stage.num}
              </button>
            )
          })}
        </>
      }
      rightCollapsedIcons={
        <>
          <button
            type="button"
            onClick={() => download('/kurikulum/export-docx')}
            title="Ekspor Dokumen Kurikulum (DOCX)"
            className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-teal-nos text-white transition hover:bg-teal-700"
          >
            <Download size={15} />
          </button>
          <Link
            to="/cbt"
            title="Lanjut Tahap 8–9 · CBT & Kisi-Kisi"
            className="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-500/10 text-sky-600 transition hover:bg-sky-500 hover:text-white dark:text-sky-300"
          >
            <MonitorCheck size={15} />
          </Link>
          <Link
            to="/rapor"
            title="Lanjut Tahap 10–13 · Nilai & Rapor"
            className="flex h-8 w-8 items-center justify-center rounded-xl bg-emerald-500/10 text-emerald-600 transition hover:bg-emerald-600 hover:text-white dark:text-emerald-300"
          >
            <Award size={15} />
          </Link>
        </>
      }
      summaryTitle={isKemenag
        ? 'Mode Kemenag · KMA 1503/2025 (Panca Cinta & P5RA)'
        : 'Mode Kemendikdasmen · Permendikdasmen 13/2025 (Deep Learning & 8DPL)'}
      summaryActions={
        <div className="flex items-center gap-1.5">
          <Badge tone={canManage ? 'success' : 'info'}>{canManage ? 'Pengelola' : 'Guru'}</Badge>
          <button
            type="button"
            onClick={() => download('/kurikulum/export-docx')}
            className="inline-flex cursor-pointer items-center gap-1 rounded-full border border-[var(--border)] px-2.5 py-1 text-[11px] font-semibold text-[var(--text)] hover:bg-black/5 dark:hover:bg-white/10"
          >
            <Download size={12} />
            <span className="hidden sm:inline">DOCX</span>
          </button>
          <button
            type="button"
            onClick={refresh}
            disabled={query.isFetching}
            className="inline-flex cursor-pointer items-center gap-1 rounded-full border border-[var(--border)] px-2 py-1 text-[11px] font-semibold text-[var(--muted)] hover:bg-black/5 dark:hover:bg-white/10"
            title="Muat ulang data kurikulum"
          >
            <RefreshCw size={12} className={query.isFetching ? 'animate-spin' : ''} />
          </button>
        </div>
      }
      summaryCard={
        <div className="flex flex-wrap items-center gap-2 text-[11px] text-[var(--muted)]">
          <span className="rounded-full bg-teal-500/10 px-2.5 py-0.5 font-semibold text-teal-700 dark:text-teal-300">
            CP Kanonik Tunggal
          </span>
          <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium dark:bg-white/[0.06]">
            ATP Bebas Lintas Elemen
          </span>
          <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium dark:bg-white/[0.06]">
            Memahami → Mengaplikasi → Merefleksi
          </span>
          <span className="rounded-full bg-amber-500/10 px-2.5 py-0.5 font-semibold text-amber-700 dark:text-amber-300">
            AI = DRAFT (Wajib Verifikasi Guru)
          </span>
        </div>
      }
      leftContent={
        <div className="space-y-4">
          {/* Phase Selector (Per-Jenjang Grouping) */}
          <div className="space-y-1.5">
            <label className="block text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">
              Konteks Jenjang / Fase (Anti-Duplikasi Kelas Paralel)
            </label>
            <select
              value={selectedPhase}
              onChange={(e) => setSelectedPhase(e.target.value)}
              className="w-full rounded-xl border border-[var(--border)] bg-[var(--surface)] px-2.5 py-1.5 text-xs font-semibold text-[var(--text)] outline-none focus:border-teal-500"
            >
              {PHASES.map((phase) => (
                <option key={phase} value={phase}>{phase}</option>
              ))}
            </select>
          </div>

          {/* 13-Stage Pedagogical Pipeline */}
          <div className="space-y-1">
            <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">
              Rantai Pedagogis 13 Tahap
            </div>
            <div className="space-y-0.5">
              {PEDAGOGICAL_13_STAGES.map((stage) => {
                const isActive = stage.tab === activeTab && activeStageNum === stage.num
                const disabled = stage.tab === 'perangkat' && !canTeach
                if (stage.externalPath) {
                  return (
                    <Link
                      key={stage.num}
                      to={stage.externalPath}
                      className="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-left transition hover:bg-black/[0.04] dark:hover:bg-white/[0.05]"
                    >
                      <span className="flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-black/[0.05] text-[10px] font-bold text-[var(--muted)] dark:bg-white/[0.08]">
                        {stage.num}
                      </span>
                      <div className="min-w-0 flex-1">
                        <div className="truncate text-xs font-medium text-[var(--text)]">{stage.label}</div>
                        <div className="truncate text-[10px] text-[var(--muted)]">{stage.hint}</div>
                      </div>
                      <ArrowRight size={11} className="shrink-0 text-[var(--muted)]" />
                    </Link>
                  )
                }
                return (
                  <button
                    key={stage.num}
                    type="button"
                    disabled={disabled}
                    onClick={() => stage.tab && setTab(stage.tab, stage.num)}
                    className={cn(
                      'flex w-full cursor-pointer items-center gap-2 rounded-xl px-2.5 py-1.5 text-left transition disabled:opacity-45',
                      isActive
                        ? 'bg-teal-500/12 text-teal-700 dark:text-teal-300'
                        : 'hover:bg-black/[0.04] dark:hover:bg-white/[0.05]',
                    )}
                  >
                    <span
                      className={cn(
                        'flex h-5 w-5 shrink-0 items-center justify-center rounded-full text-[10px] font-bold',
                        isActive
                          ? 'bg-teal-nos text-white'
                          : 'bg-black/[0.05] text-[var(--muted)] dark:bg-white/[0.08]',
                      )}
                    >
                      {stage.num}
                    </span>
                    <div className="min-w-0 flex-1">
                      <div className="truncate text-xs font-semibold text-[var(--text)]">{stage.label}</div>
                      <div className="truncate text-[10px] text-[var(--muted)]">{stage.hint}</div>
                    </div>
                  </button>
                )
              })}
            </div>
          </div>

          {/* Governance & Administration Tabs */}
          <div className="space-y-1 border-t border-[var(--border)] pt-3">
            <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">
              Tata Kelola Kurikulum
            </div>
            <div className="space-y-0.5">
              {governanceTabs.map((item) => {
                const Icon = item.icon
                const active = activeTab === item.id
                return (
                  <button
                    key={item.id}
                    type="button"
                    onClick={() => setTab(item.id)}
                    className={cn(
                      'flex w-full cursor-pointer items-center gap-2 rounded-xl px-2.5 py-1.5 text-left text-xs font-medium transition',
                      active
                        ? 'bg-teal-500/12 font-bold text-teal-700 dark:text-teal-300'
                        : 'text-[var(--muted)] hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]',
                    )}
                  >
                    <Icon size={14} className="shrink-0" />
                    <span className="min-w-0 flex-1 truncate">{item.label}</span>
                    {typeof item.badge === 'number' && (
                      <span className="rounded-full bg-black/[0.06] px-1.5 py-0.5 text-[10px] font-bold dark:bg-white/[0.08]">
                        {item.badge}
                      </span>
                    )}
                  </button>
                )
              })}
            </div>
          </div>
        </div>
      }
      rightContent={
        <div className="space-y-4">
          {/* Live Document Stats */}
          <div className="rounded-xl border border-[var(--border)] bg-black/[0.015] p-3 space-y-2 dark:bg-white/[0.025]">
            <div className="flex items-center justify-between text-xs font-bold text-[var(--text)]">
              <span>Status Perangkat</span>
              <span className="text-[10px] font-semibold text-teal-700 dark:text-teal-300">{selectedPhase}</span>
            </div>
            <div className="grid grid-cols-2 gap-2">
              <div className="rounded-lg bg-[var(--surface)] p-2 border border-[var(--border)]">
                <div className="text-[10px] text-[var(--muted)]">Bank CP</div>
                <div className="text-sm font-extrabold text-[var(--text)]">{data?.cp_bank_count ?? '—'}</div>
              </div>
              <div className="rounded-lg bg-[var(--surface)] p-2 border border-[var(--border)]">
                <div className="text-[10px] text-[var(--muted)]">Perangkat Ajar</div>
                <div className="text-sm font-extrabold text-[var(--text)]">{data?.perangkat_stats.total ?? '—'}</div>
              </div>
            </div>
          </div>

          {/* Regulatory Compliance Guardrails Checklist */}
          <div className="rounded-xl border border-[var(--border)] p-3 space-y-2">
            <div className="flex items-center gap-1.5 text-xs font-bold text-[var(--text)]">
              <ShieldCheck size={14} className="text-teal-600 dark:text-teal-300" />
              <span>Guardrails Regulasi Aktif</span>
            </div>
            <ul className="space-y-1.5 text-[11px] leading-snug text-[var(--muted)]">
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>{isKemenag ? 'Panca Cinta & P5RA (KMA 1503/2025)' : '8 Dimensi Profil Lulusan (BSKAP 058/2025)'}</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Diferensiasi 3 kelompok (Awal, Siap, Mahir)</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Mapel Koding &amp; AI maks. 2 JP/minggu</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>
                  {canHitlApprove
                    ? 'Verifikasi Human-in-the-Loop aktif (guru mengesahkan draf AI)'
                    : 'Mode baca — pengesahan hanya oleh guru pengampu'}
                </span>
              </li>
            </ul>
          </div>

          {/* Studio Quick Actions */}
          <div className="space-y-2">
            <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Aksi Dokumen &amp; Hilir</div>
            <button
              type="button"
              onClick={() => download('/kurikulum/export-docx')}
              className="flex w-full cursor-pointer items-center gap-2.5 rounded-xl bg-teal-nos px-3 py-2.5 text-xs font-bold text-white transition hover:bg-teal-700"
            >
              <Download size={15} />
              <span className="flex-1 text-left">Ekspor Dokumen Kurikulum (DOCX)</span>
            </button>
            <Link
              to="/cbt"
              className="flex w-full items-center gap-2.5 rounded-xl border border-[var(--border)] bg-black/[0.015] px-3 py-2 text-xs font-semibold text-[var(--text)] transition hover:border-teal-500/40 dark:bg-white/[0.025]"
            >
              <MonitorCheck size={15} className="text-sky-600 dark:text-sky-300" />
              <span className="flex-1">Lanjut Tahap 8–9 · CBT &amp; Kisi-Kisi</span>
              <ArrowRight size={13} className="text-[var(--muted)]" />
            </Link>
            <Link
              to="/rapor"
              className="flex w-full items-center gap-2.5 rounded-xl border border-[var(--border)] bg-black/[0.015] px-3 py-2 text-xs font-semibold text-[var(--text)] transition hover:border-teal-500/40 dark:bg-white/[0.025]"
            >
              <Award size={15} className="text-emerald-600 dark:text-emerald-300" />
              <span className="flex-1">Lanjut Tahap 10–13 · Nilai &amp; Rapor</span>
              <ArrowRight size={13} className="text-[var(--muted)]" />
            </Link>
          </div>
        </div>
      }
      promptBar={canAi ? (
        <form onSubmit={handleAiSubmit} className="flex items-center gap-2 rounded-full border border-[var(--border)] bg-black/[0.02] px-3.5 py-1.5 dark:bg-white/[0.03]">
          <Sparkles size={15} className="shrink-0 text-teal-600 dark:text-teal-300" />
          <input
            value={aiPrompt}
            onChange={(e) => setAiPrompt(e.target.value)}
            placeholder={`Minta draf AI untuk ${selectedPhase} (status DRAFT · tanpa data pribadi siswa)…`}
            className="h-8 min-w-0 flex-1 bg-transparent text-xs text-[var(--text)] outline-none placeholder:text-[var(--muted)]"
          />
          <button
            type="submit"
            aria-label="Kirim ke Asisten Pedagogi AI"
            className="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full bg-teal-nos text-white transition hover:bg-teal-700"
          >
            <Send size={14} />
          </button>
        </form>
      ) : undefined}
    >
      <div className="space-y-4">
        <div className="flex flex-wrap items-center justify-between gap-2">
          <div>
            <h1 className="text-lg font-bold tracking-tight text-[var(--text)]">
              Kurikulum &amp; Perangkat Ajar 13 Tahap
            </h1>
            <p className="text-xs text-[var(--muted)]">
              {boot.school.terminology.curriculum_document} · {boot.school.nama} · {selectedPhase}
            </p>
          </div>
          <div className="flex items-center gap-1.5">
            <button
              type="button"
              onClick={() => setTab('cp', 1)}
              className={cn(
                'inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition',
                activeTab === 'cp'
                  ? 'border-teal-500 bg-teal-500/10 text-teal-700 dark:text-teal-300'
                  : 'border-[var(--border)] text-[var(--muted)] hover:text-[var(--text)]',
              )}
            >
              <BookMarked size={13} />
              <span>Bank CP</span>
            </button>
            {canTeach && (
              <button
                type="button"
                onClick={() => setTab('perangkat', 2)}
                className={cn(
                  'inline-flex cursor-pointer items-center gap-1.5 rounded-full border px-3 py-1 text-xs font-semibold transition',
                  activeTab === 'perangkat'
                    ? 'border-teal-500 bg-teal-500/10 text-teal-700 dark:text-teal-300'
                    : 'border-[var(--border)] text-[var(--muted)] hover:text-[var(--text)]',
                )}
              >
                <FileCheck2 size={13} />
                <span>Perangkat Ajar</span>
              </button>
            )}
          </div>
        </div>

        {renderTabBody()}
      </div>
    </TriPanelWorkspace>
  )
}
