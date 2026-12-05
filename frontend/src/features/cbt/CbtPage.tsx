import { useState, type FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import {
  ArrowLeft, ArrowRight, Award, BarChart3, BookOpen, CalendarClock,
  CheckCircle2, ClipboardList, FolderKanban, LayoutDashboard, RefreshCw, Send,
  Settings2, ShieldCheck, Sparkles,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { cn } from '../../lib/utils'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, Skeleton } from '../../components/ui/ui'
import { TriPanelWorkspace } from '../../components/ui/TriPanelWorkspace'
import { canAccessModule } from '../../app/permissions'
import type { CbtBank, CbtOptions, CbtOverview, CbtSchedule } from './types'
import { OverviewTab } from './OverviewTab'
import { SetupTab } from './SetupTab'
import { BankTab } from './BankTab'
import { ScheduleTab } from './ScheduleTab'
import { ExecutionTab } from './ExecutionTab'
import { ResultsTab } from './ResultsTab'
import { KisiKisiTab, computeCognitiveSummary, loadSavedKisiKisi, type KisiKisiRow } from './KisiKisiTab'

type CbtTab = 'overview' | 'kisikisi' | 'setup' | 'banks' | 'schedules' | 'execution' | 'results'

const EXAM_CATEGORIES = [
  'Sumatif Lingkup Materi',
  'Sumatif Tengah Semester (STS / PTS)',
  'Sumatif Akhir Semester (SAS / ASAS)',
]

export default function CbtPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const navigate = useNavigate()
  const [searchParams, setSearchParams] = useSearchParams()
  const [notice, setNotice] = useState<string | null>(null)
  const [examCategory, setExamCategory] = useState(EXAM_CATEGORIES[0])
  const [aiPrompt, setAiPrompt] = useState('')
  const [kisiRows, setKisiRows] = useState<KisiKisiRow[]>(() => loadSavedKisiKisi(boot.tenant.code))
  const cogSummary = computeCognitiveSummary(kisiRows)

  const overviewQuery = useQuery({ queryKey: ['cbt-overview'], queryFn: async () => apiFetch<CbtOverview>('/cbt/overview?page=1&per_page=20') })
  const optionsQuery = useQuery({ queryKey: ['cbt-options'], queryFn: async () => apiFetch<CbtOptions>('/cbt/options') })
  const banksQuery = useQuery({ queryKey: ['cbt-banks', ''], queryFn: async () => apiFetch<CbtBank[]>('/cbt/banks') })
  const schedulesQuery = useQuery({ queryKey: ['cbt-schedules'], queryFn: async () => apiFetch<CbtSchedule[]>('/cbt/schedules') })

  const permissions = boot.user.permissions.cbt
  const canAi = canAccessModule(boot, 'ai_studio')
  const canHitlApprove = Boolean(boot.user.permissions.ai_studio?.hitl_approve ?? permissions.teach)

  const tabs: Array<{ key: CbtTab; label: string; hint: string; icon: typeof LayoutDashboard; visible: boolean }> = [
    { key: 'overview', label: 'Command Center', hint: 'Ringkasan sesi & kesiapan', icon: LayoutDashboard, visible: true },
    { key: 'kisikisi', label: 'Tahap 8 · Kisi-Kisi', hint: 'Lahir dari Modul Ajar & TP', icon: ClipboardList, visible: permissions.teach },
    { key: 'banks', label: 'Tahap 9 · Bank & Soal', hint: 'Butir soal lahir dari kisi-kisi', icon: FolderKanban, visible: permissions.teach },
    { key: 'schedules', label: 'Jadwal & Paket Ujian', hint: 'Token dinamis & rombel', icon: CalendarClock, visible: true },
    { key: 'execution', label: 'Pelaksanaan Live', hint: 'Proktor & pengawasan tab', icon: ShieldCheck, visible: permissions.proktor },
    { key: 'results', label: 'Koreksi HITL & Hasil', hint: 'Esai, KKTP, & remedial', icon: BarChart3, visible: permissions.teach },
    { key: 'setup', label: 'Setup Administrasi CBT', hint: 'Sesi, ruang, & kartu', icon: Settings2, visible: permissions.manage },
  ]

  const visibleTabs = tabs.filter((item) => item.visible)
  const requestedTab = searchParams.get('tab') as CbtTab | null
  const activeTab: CbtTab = visibleTabs.find((item) => item.key === requestedTab)?.key ?? 'overview'

  const setTab = (nextTab: CbtTab) => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.set('tab', nextTab)
      return next
    })
  }

  if (overviewQuery.isLoading || optionsQuery.isLoading) {
    return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  }
  if (overviewQuery.error || !overviewQuery.data || optionsQuery.error || !optionsQuery.data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat CBT Command Center</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{((overviewQuery.error || optionsQuery.error) as Error | null)?.message}</p>
        <Button onClick={() => { overviewQuery.refetch(); optionsQuery.refetch() }}>Coba Lagi</Button>
      </Card>
    )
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

  const handleAiSubmit = (e: FormEvent) => {
    e.preventDefault()
    const raw = aiPrompt.trim()
    const promptWithContext = raw
      ? `[AGT-EVL | ${examCategory} | Tahap 8–9 CBT | LOTS<=30% MOTS=40% HOTS>=30% | Status DRAFT HITL | Anonimisasi UU PDP] ${raw}`
      : `[AGT-EVL | ${examCategory}] Bantu saya menyusun kisi-kisi & stimulus soal HOTS kontekstual terikat TP (status DRAFT untuk verifikasi guru).`
    try { sessionStorage.setItem('nos.pendingAiPrompt', promptWithContext) } catch { /* ignore */ }
    navigate('/ai-studio')
  }

  return (
    <TriPanelWorkspace
      leftTitle="Tahap 8–9 · CBT & Evaluasi"
      rightTitle="Studio Soal & Kepatuhan"
      leftCollapsedIcons={
        <>
          {visibleTabs.map((item) => {
            const Icon = item.icon
            const active = activeTab === item.key
            return (
              <button
                key={`rail-${item.key}`}
                type="button"
                onClick={() => setTab(item.key)}
                title={item.label}
                className={cn(
                  'flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl transition',
                  active
                    ? 'bg-teal-nos text-white'
                    : 'bg-black/[0.04] text-[var(--muted)] hover:bg-teal-500/15 hover:text-teal-700 dark:bg-white/[0.06] dark:hover:text-teal-300',
                )}
              >
                <Icon size={15} />
              </button>
            )
          })}
        </>
      }
      rightCollapsedIcons={
        <>
          <Link
            to="/rapor"
            title="Sahkan & Lanjut ke Buku Nilai / Rapor"
            className="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-nos text-white transition hover:bg-teal-700"
          >
            <Award size={15} />
          </Link>
          <Link
            to="/kurikulum"
            title="Tinjau TP & Rubrik (Kurikulum)"
            className="flex h-8 w-8 items-center justify-center rounded-xl bg-violet-500/10 text-violet-600 transition hover:bg-violet-600 hover:text-white dark:text-violet-300"
          >
            <BookOpen size={15} />
          </Link>
        </>
      }
      summaryTitle={`CBT & Evaluasi AI (AGT-EVL) · ${examCategory}`}
      summaryActions={
        <div className="flex items-center gap-1.5">
          <Badge tone={permissions.manage ? 'success' : 'info'}>{permissions.manage ? 'Admin CBT' : permissions.proktor ? 'Guru & Proktor' : 'Guru'}</Badge>
          <button
            type="button"
            onClick={refreshAll}
            disabled={overviewQuery.isFetching}
            className="inline-flex cursor-pointer items-center gap-1 rounded-full border border-[var(--border)] px-2.5 py-1 text-[11px] font-semibold text-[var(--muted)] hover:bg-black/5 dark:hover:bg-white/10"
            title="Muat ulang data CBT"
          >
            <RefreshCw size={12} className={overviewQuery.isFetching ? 'animate-spin' : ''} />
            <span className="hidden sm:inline">Muat Ulang</span>
          </button>
        </div>
      }
      summaryCard={
        <div className="flex flex-wrap items-center gap-2 text-[11px] text-[var(--muted)]">
          <span className="rounded-full bg-teal-500/10 px-2.5 py-0.5 font-semibold text-teal-700 dark:text-teal-300">
            Zero-Orphan (Wajib tp_id)
          </span>
          <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium dark:bg-white/[0.06]">
            LOTS ≤30% · MOTS 40% · HOTS ≥30%
          </span>
          <span className="rounded-full bg-amber-500/10 px-2.5 py-0.5 font-semibold text-amber-700 dark:text-amber-300">
            Esai AI = PENDING_TEACHER_APPROVAL
          </span>
          <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium dark:bg-white/[0.06]">
            KKTP (Anti-KKM &amp; Anti-Ranking)
          </span>
        </div>
      }
      leftContent={
        <div className="space-y-4">
          {/* Exam Category Selector */}
          <div className="space-y-1.5">
            <label className="block text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">
              Jenis Asesmen Aktif
            </label>
            <select
              value={examCategory}
              onChange={(e) => setExamCategory(e.target.value)}
              className="w-full rounded-xl border border-[var(--border)] bg-[var(--surface)] px-2.5 py-1.5 text-xs font-semibold text-[var(--text)] outline-none focus:border-teal-500"
            >
              {EXAM_CATEGORIES.map((cat) => (
                <option key={cat} value={cat}>{cat}</option>
              ))}
            </select>
          </div>

          {/* CBT Workflow Navigation */}
          <div className="space-y-1">
            <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">
              Alur Kerja CBT
            </div>
            <div className="space-y-0.5">
              {visibleTabs.map((item) => {
                const Icon = item.icon
                const active = activeTab === item.key
                const badge = item.key === 'kisikisi'
                  ? kisiRows.length
                  : item.key === 'banks'
                    ? banks.length
                    : item.key === 'schedules'
                      ? schedules.length
                      : undefined
                return (
                  <button
                    key={item.key}
                    type="button"
                    onClick={() => setTab(item.key)}
                    className={cn(
                      'flex w-full cursor-pointer items-center gap-2.5 rounded-xl px-2.5 py-2 text-left transition',
                      active
                        ? 'bg-teal-500/12 text-teal-700 dark:text-teal-300'
                        : 'hover:bg-black/[0.04] dark:hover:bg-white/[0.05]',
                    )}
                  >
                    <Icon size={15} className="shrink-0" />
                    <div className="min-w-0 flex-1">
                      <div className="truncate text-xs font-semibold text-[var(--text)]">{item.label}</div>
                      <div className="truncate text-[10px] text-[var(--muted)]">{item.hint}</div>
                    </div>
                    {typeof badge === 'number' && (
                      <span className="rounded-full bg-black/[0.06] px-1.5 py-0.5 text-[10px] font-bold dark:bg-white/[0.08]">
                        {badge}
                      </span>
                    )}
                  </button>
                )
              })}
            </div>
          </div>

          {/* Closed-Loop Pedagogical Links */}
          <div className="space-y-1.5 border-t border-[var(--border)] pt-3">
            <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">
              Rantai Pedagogis (Hulu &amp; Hilir)
            </div>
            <Link
              to="/kurikulum"
              className="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-[var(--muted)] transition hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]"
            >
              <ArrowLeft size={13} />
              <span>Tahap 1–7 · Kurikulum &amp; TP</span>
            </Link>
            <Link
              to="/rapor"
              className="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-[var(--muted)] transition hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]"
            >
              <Award size={13} />
              <span className="flex-1">Tahap 10–13 · Nilai &amp; Rapor</span>
              <ArrowRight size={12} />
            </Link>
          </div>
        </div>
      }
      rightContent={
        <div className="space-y-4">
          {/* Live CBT Stats */}
          <div className="rounded-xl border border-[var(--border)] bg-black/[0.015] p-3 space-y-2 dark:bg-white/[0.025]">
            <div className="text-xs font-bold text-[var(--text)]">Ringkasan Bank &amp; Sesi</div>
            <div className="grid grid-cols-2 gap-2">
              <div className="rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
                <div className="text-[10px] text-[var(--muted)]">Bank Soal</div>
                <div className="text-sm font-extrabold text-[var(--text)]">{banks.length}</div>
              </div>
              <div className="rounded-lg border border-[var(--border)] bg-[var(--surface)] p-2">
                <div className="text-[10px] text-[var(--muted)]">Jadwal / Paket</div>
                <div className="text-sm font-extrabold text-[var(--text)]">{schedules.length}</div>
              </div>
            </div>
          </div>

          {/* Live Cognitive Proportion (Real-time from Kisi-Kisi) */}
          <div className="rounded-xl border border-[var(--border)] p-3 space-y-2">
            <div className="flex items-center justify-between text-xs font-bold text-[var(--text)]">
              <span>Proporsi Kognitif</span>
              <span className="text-[10px] font-semibold text-teal-700 dark:text-teal-300">
                {cogSummary.total > 0 ? `${cogSummary.total} butir` : 'Standar acuan'}
              </span>
            </div>
            <div className="flex h-2 w-full overflow-hidden rounded-full bg-black/10 dark:bg-white/10">
              <div className="bg-sky-500 transition-all" style={{ width: `${cogSummary.total > 0 ? cogSummary.lotsPct : 30}%` }} title="LOTS" />
              <div className="bg-amber-500 transition-all" style={{ width: `${cogSummary.total > 0 ? cogSummary.motsPct : 40}%` }} title="MOTS" />
              <div className="bg-emerald-600 transition-all" style={{ width: `${cogSummary.total > 0 ? cogSummary.hotsPct : 30}%` }} title="HOTS" />
            </div>
            <div className="flex justify-between text-[10px] font-semibold text-[var(--muted)]">
              <span>LOTS {cogSummary.total > 0 ? `${cogSummary.lotsPct}%` : '≤30%'}</span>
              <span>MOTS {cogSummary.total > 0 ? `${cogSummary.motsPct}%` : '40%'}</span>
              <span>HOTS {cogSummary.total > 0 ? `${cogSummary.hotsPct}%` : '≥30%'}</span>
            </div>
          </div>

          {/* Guardrails Checklist */}
          <div className="rounded-xl border border-[var(--border)] p-3 space-y-2">
            <div className="flex items-center gap-1.5 text-xs font-bold text-[var(--text)]">
              <ShieldCheck size={14} className="text-teal-600 dark:text-teal-300" />
              <span>Guardrails Evaluasi &amp; Hukum</span>
            </div>
            <ul className="space-y-1.5 text-[11px] leading-snug text-[var(--muted)]">
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Setiap butir soal wajib terikat Tujuan Pembelajaran (`tp_id`)</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>
                  {canHitlApprove
                    ? 'Koreksi esai AI berstatus draf — wajib pengesahan guru (HITL)'
                    : 'Mode baca — pengesahan skor hanya oleh guru pengampu'}
                </span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Remedial terarah per indikator TP (bukan tes ulang soal sama)</span>
              </li>
              <li className="flex items-start gap-1.5">
                <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                <span>Anonimisasi identitas siswa sebelum analisis AI (UU PDP 27/2022)</span>
              </li>
            </ul>
          </div>

          {/* Studio Next-Stage Actions */}
          <div className="space-y-2">
            <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Lanjut Rantai Penilaian</div>
            <Link
              to="/rapor"
              className="flex w-full items-center gap-2.5 rounded-xl bg-teal-nos px-3 py-2.5 text-xs font-bold text-white transition hover:bg-teal-700"
            >
              <Award size={15} />
              <span className="flex-1">Sahkan &amp; Lanjut ke Buku Nilai / Rapor</span>
              <ArrowRight size={13} />
            </Link>
            <Link
              to="/kurikulum"
              className="flex w-full items-center gap-2.5 rounded-xl border border-[var(--border)] bg-black/[0.015] px-3 py-2 text-xs font-semibold text-[var(--text)] transition hover:border-teal-500/40 dark:bg-white/[0.025]"
            >
              <BookOpen size={15} className="text-violet-600 dark:text-violet-300" />
              <span className="flex-1">Tinjau TP &amp; Rubrik (Kurikulum)</span>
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
            placeholder="Minta AGT-EVL buat stimulus HOTS, kisi-kisi, analisis butir, atau remedial terarah (anonim)…"
            className="h-8 min-w-0 flex-1 bg-transparent text-xs text-[var(--text)] outline-none placeholder:text-[var(--muted)]"
          />
          <button
            type="submit"
            aria-label="Kirim ke Asisten Evaluasi AGT-EVL"
            className="inline-flex h-8 w-8 shrink-0 cursor-pointer items-center justify-center rounded-full bg-teal-nos text-white transition hover:bg-teal-700"
          >
            <Send size={14} />
          </button>
        </form>
      ) : undefined}
    >
      <div className="space-y-4">
        <div>
          <h1 className="text-lg font-bold tracking-tight text-[var(--text)]">
            CBT Command Center &amp; Evaluasi AI
          </h1>
          <p className="text-xs text-[var(--muted)]">
            Tahap 8–9 · Bank soal terikat TP, pelaksanaan aman, koreksi esai HITL, dan analisis KKTP · {boot.school.nama}
          </p>
        </div>

        {notice && (
          <div role="status" className="rounded-xl border border-emerald-500/40 bg-emerald-500/10 px-4 py-2 text-xs font-semibold text-emerald-700 dark:text-emerald-300">
            {notice}
          </div>
        )}

        {activeTab === 'overview' && <OverviewTab boot={boot} overview={overview} onNotice={setNotice} />}
        {activeTab === 'kisikisi' && permissions.teach && (
          <KisiKisiTab
            boot={boot}
            examCategory={examCategory}
            rows={kisiRows}
            onChangeRows={setKisiRows}
            onGoToBank={() => setTab('banks')}
            onNotice={setNotice}
          />
        )}
        {activeTab === 'setup' && permissions.manage && <SetupTab boot={boot} options={options} schedules={schedules} onNotice={setNotice} />}
        {activeTab === 'banks' && permissions.teach && <BankTab boot={boot} options={options} onNotice={setNotice} />}
        {activeTab === 'schedules' && <ScheduleTab boot={boot} options={options} banks={banks} onNotice={setNotice} />}
        {activeTab === 'execution' && permissions.proktor && <ExecutionTab boot={boot} options={options} schedules={schedules} onNotice={setNotice} />}
        {activeTab === 'results' && permissions.teach && <ResultsTab boot={boot} options={options} schedules={schedules} onNotice={setNotice} />}
      </div>
    </TriPanelWorkspace>
  )
}
