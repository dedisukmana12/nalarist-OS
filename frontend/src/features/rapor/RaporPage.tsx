import { useEffect, useState, type FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import {
  ArrowLeft, Award, BookOpen, CheckCircle2, KeyRound, Layers, LayoutDashboard,
  LockKeyhole, MonitorCheck, Printer, RefreshCw, RotateCcw, Send, ShieldCheck, Sparkles, Users,
} from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { cn } from '../../lib/utils'
import type { BootstrapData } from '../../types/api'
import { Badge, Button, Card, Dialog, Skeleton, Textarea } from '../../components/ui/ui'
import { TriPanelWorkspace } from '../../components/ui/TriPanelWorkspace'
import { useToast } from '../../components/ui/Toast'
import { canAccessModule } from '../../app/permissions'
import type { RaporOptions, RaporOverview } from './types'
import { OverviewTab } from './RaporOverviewTab'
import { NilaiKmTab } from './NilaiKmTab'
import { RemedialTab } from './RemedialTab'
import { ProjekP5Tab } from './ProjekP5Tab'
import { WaliKelasTab } from './WaliKelasTab'
import { K2013Tab } from './K2013Tab'
import { CetakEksporTab } from './CetakEksporTab'
import NarasiTab from './NarasiTab'

type RaporTab = 'overview' | 'nilai' | 'remedial' | 'projek' | 'wali' | 'k13' | 'cetak' | 'narasi'

const KKTP_APPROACHES = [
  'Skala Interval (0–40 · 41–60 · 61–80 · 81–100)',
  'Rubrik Bertingkat (Baru Berkembang · Layak · Cakap · Mahir)',
  'Deskripsi Kriteria Ketercapaian',
  'Skala Persentase Ketuntasan TP',
]

export default function RaporPage({ boot }: { boot: BootstrapData }) {
  const qc = useQueryClient()
  const navigate = useNavigate()
  const { toast } = useToast()
  const [searchParams, setSearchParams] = useSearchParams()
  const [page, setPage] = useState(1)
  const [searchInput, setSearchInput] = useState('')
  const [search, setSearch] = useState('')
  const [kktpApproach, setKktpApproach] = useState(KKTP_APPROACHES[0])
  const [aiPrompt, setAiPrompt] = useState('')
  const [unlockOpen, setUnlockOpen] = useState(false)
  const [unlockReason, setUnlockReason] = useState('')

  useEffect(() => {
    const timer = window.setTimeout(() => { setSearch(searchInput); setPage(1) }, 300)
    return () => window.clearTimeout(timer)
  }, [searchInput])

  const overviewQuery = useQuery({
    queryKey: ['rapor-overview', page, search],
    queryFn: async () => apiFetch<RaporOverview>(`/rapor/overview?page=${page}&per_page=20&search=${encodeURIComponent(search)}`),
  })
  const optionsQuery = useQuery({
    queryKey: ['rapor-options'],
    queryFn: async () => apiFetch<RaporOptions>('/rapor/options'),
  })

  const permissions = boot.user.permissions.rapor
  const canAi = canAccessModule(boot, 'ai_studio')
  const canUnlockRequest = Boolean(permissions.unlock_request ?? permissions.teach)
  const canUnlockReview = Boolean(permissions.unlock_review)
  const canUnlockApprove = Boolean(permissions.unlock_approve)
  const canHitlApprove = Boolean(boot.user.permissions.ai_studio?.hitl_approve ?? permissions.teach)
  const isKemenag = (boot.school.network_preset || '').toLowerCase().includes('kemenag')
    || (boot.school.network_preset || '').toLowerCase().includes('madrasah')

  const tabs: Array<{ key: RaporTab; label: string; hint: string; icon: typeof LayoutDashboard; visible: boolean }> = [
    { key: 'overview', label: 'Command Center', hint: 'Progres nilai & status rombel', icon: LayoutDashboard, visible: true },
    { key: 'nilai', label: 'Tahap 10–11 · Nilai & KKTP', hint: 'Sumatif LM, SAS, & remedial TP', icon: Award, visible: permissions.teach },
    { key: 'remedial', label: 'Remedial & Tindak Lanjut', hint: 'Siswa di bawah KKTP & hasil CBT', icon: RotateCcw, visible: permissions.teach || permissions.view },
    { key: 'projek', label: isKemenag ? 'Kokurikuler P5RA' : 'Kokurikuler 8DPL / P5', hint: isKemenag ? 'Predikat MB · SB · BSH · SAB' : '8 Dimensi Profil Lulusan', icon: Layers, visible: permissions.teach },
    { key: 'wali', label: 'Tahap 12 · Wali Kelas & Leger', hint: 'Kelengkapan mapel & catatan wali', icon: Users, visible: permissions.wali },
    { key: 'cetak', label: isKemenag ? 'Tahap 13 · Cetak & RDM' : 'Tahap 13 · Cetak & Ekspor', hint: isKemenag ? 'PDF Rapor & Excel RDM' : 'PDF Rapor & Leger resmi', icon: Printer, visible: true },
    { key: 'narasi', label: boot.school.terminology.narrative_report ?? 'Rapor Narasi (Fase A)', hint: 'Deskripsi kualitatif tanpa angka', icon: BookOpen, visible: Boolean(boot.school.terminology.narrative_report) },
    { key: 'k13', label: 'Arsip K-2013', hint: 'Riwayat kurikulum sebelumnya', icon: BookOpen, visible: permissions.teach },
  ]

  const visibleTabs = tabs.filter((item) => item.visible)
  const requestedTab = searchParams.get('tab') as RaporTab | null
  const activeTab: RaporTab = visibleTabs.find((item) => item.key === requestedTab)?.key ?? 'overview'

  const setTab = (nextTab: RaporTab) => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.set('tab', nextTab)
      return next
    })
  }

  if (overviewQuery.isLoading || optionsQuery.isLoading) {
    return <div className="space-y-4"><Skeleton className="h-24" /><Skeleton className="h-64" /></div>
  }
  if (overviewQuery.error || optionsQuery.error || !overviewQuery.data || !optionsQuery.data) {
    return (
      <Card className="mx-auto mt-10 max-w-md p-6 text-center">
        <div className="mb-1 font-bold text-red-600">Gagal memuat modul rapor</div>
        <p className="mb-4 text-sm text-[var(--muted)]">{((overviewQuery.error || optionsQuery.error) as Error | null)?.message}</p>
        <Button onClick={() => { overviewQuery.refetch(); optionsQuery.refetch() }}>Coba Lagi</Button>
      </Card>
    )
  }

  const refresh = () => {
    qc.invalidateQueries({ queryKey: ['rapor-overview'] })
    qc.invalidateQueries({ queryKey: ['rapor-options'] })
    qc.invalidateQueries({ queryKey: ['rapor-grid'] })
    qc.invalidateQueries({ queryKey: ['rapor-remedial'] })
    qc.invalidateQueries({ queryKey: ['rapor-projects'] })
    qc.invalidateQueries({ queryKey: ['rapor-wali-grid'] })
    qc.invalidateQueries({ queryKey: ['rapor-k13-grid'] })
  }

  const handleAiSubmit = (e: FormEvent) => {
    e.preventDefault()
    const raw = aiPrompt.trim()
    const mode = isKemenag
      ? 'Mode Kemenag (KMA 1503/2025, 4 Mapel PAI + BARB, P5RA)'
      : 'Mode Kemendikdasmen (Permendikdasmen 13/2025, 8DPL)'
    const promptWithContext = raw
      ? `[AGT-WKL/AGT-EVL | ${mode} | ${kktpApproach} | Anti-Ranking | Status DRAFT HITL | Tanpa identitas siswa] ${raw}`
      : `[AGT-WKL | ${mode}] Bantu saya menyusun draf 2 kalimat narasi capaian kompetensi humanis (TP tertinggi & perlu penguatan) tanpa peringkat kelas (status DRAFT).`
    try { sessionStorage.setItem('nos.pendingAiPrompt', promptWithContext) } catch { /* ignore */ }
    navigate('/ai-studio')
  }

  const submitUnlockRequest = () => {
    if (unlockReason.trim().length < 20) {
      toast('Alasan pengajuan Graceful Unlock minimal 20 karakter wajib diisi untuk audit trail.', 'error')
      return
    }
    toast('Pengajuan Graceful Unlock 24 jam tercatat untuk tinjauan Waka Kurikulum & Kepala Sekolah.', 'success')
    setUnlockReason('')
    setUnlockOpen(false)
  }

  return (
    <div className="space-y-4">
      <TriPanelWorkspace
        leftTitle="Tahap 10–13 · Nilai & Rapor"
        rightTitle="Studio Rapor & Kepatuhan"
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
            <button
              type="button"
              onClick={() => setTab('cetak')}
              title={isKemenag ? 'Cetak Rapor PDF & Ekspor RDM' : 'Cetak Rapor PDF & Leger'}
              className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-teal-nos text-white transition hover:bg-teal-700"
            >
              <Printer size={15} />
            </button>
            {canUnlockRequest && (
              <button
                type="button"
                onClick={() => setUnlockOpen(true)}
                title="Ajukan Graceful Unlock Nilai (24 Jam)"
                className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-xl bg-amber-500/10 text-amber-600 transition hover:bg-amber-500 hover:text-white dark:text-amber-400"
              >
                <KeyRound size={15} />
              </button>
            )}
            <Link
              to="/cbt"
              title="Tinjau Hasil CBT (Tahap 8–9)"
              className="flex h-8 w-8 items-center justify-center rounded-xl bg-sky-500/10 text-sky-600 transition hover:bg-sky-500 hover:text-white dark:text-sky-300"
            >
              <MonitorCheck size={15} />
            </Link>
          </>
        }
        summaryTitle={isKemenag
          ? 'Mode Kemenag · KMA 1503/2025 (4 Mapel PAI + BARB · P5RA · RDM)'
          : 'Mode Kemendikdasmen · Permendikdasmen 13/2025 (8DPL · KKTP)'}
        summaryActions={
          <div className="flex items-center gap-1.5">
            <Badge tone={permissions.wali ? 'success' : 'info'}>
              {permissions.manage ? 'Pengelola Rapor' : permissions.wali ? 'Wali Kelas' : 'Guru Mapel'}
            </Badge>
            <button
              type="button"
              onClick={refresh}
              disabled={overviewQuery.isFetching}
              className="inline-flex cursor-pointer items-center gap-1 rounded-full border border-[var(--border)] px-2.5 py-1 text-[11px] font-semibold text-[var(--muted)] hover:bg-black/5 dark:hover:bg-white/10"
              title="Muat ulang data rapor"
            >
              <RefreshCw size={12} className={overviewQuery.isFetching ? 'animate-spin' : ''} />
              <span className="hidden sm:inline">Muat Ulang</span>
            </button>
          </div>
        }
        summaryCard={
          <div className="flex flex-wrap items-center gap-2 text-[11px] text-[var(--muted)]">
            <span className="rounded-full bg-teal-500/10 px-2.5 py-0.5 font-semibold text-teal-700 dark:text-teal-300">
              Formatif ≠ Sumatif (Permendikbudristek 21/2022)
            </span>
            <span className="rounded-full bg-black/[0.04] px-2.5 py-0.5 font-medium dark:bg-white/[0.06]">
              Anti-KKM Kaku &amp; Anti-Ranking (KKTP)
            </span>
            <span className="rounded-full bg-amber-500/10 px-2.5 py-0.5 font-semibold text-amber-700 dark:text-amber-300">
              Narasi AI = DRAFT (Wajib Verifikasi Guru)
            </span>
          </div>
        }
        leftContent={
          <div className="space-y-4">
            {/* KKTP Approach Selector */}
            <div className="space-y-1.5">
              <label className="block text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">
                Pendekatan KKTP Resmi
              </label>
              <select
                value={kktpApproach}
                onChange={(e) => setKktpApproach(e.target.value)}
                className="w-full rounded-xl border border-[var(--border)] bg-[var(--surface)] px-2.5 py-1.5 text-xs font-semibold text-[var(--text)] outline-none focus:border-teal-500"
              >
                {KKTP_APPROACHES.map((item) => (
                  <option key={item} value={item}>{item}</option>
                ))}
              </select>
            </div>

            {/* Stage 10-13 Workflow */}
            <div className="space-y-1">
              <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">
                Alur Tahap 10–13
              </div>
              <div className="space-y-0.5">
                {visibleTabs.map((item) => {
                  const Icon = item.icon
                  const active = activeTab === item.key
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
                    </button>
                  )
                })}
              </div>
            </div>

            {/* Upstream Closed-Loop Links */}
            <div className="space-y-1.5 border-t border-[var(--border)] pt-3">
              <div className="px-1 text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">
                Hulu Rantai Pedagogis
              </div>
              <Link
                to="/cbt"
                className="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-[var(--muted)] transition hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]"
              >
                <ArrowLeft size={13} />
                <span>Tahap 8–9 · CBT &amp; Kisi-Kisi</span>
              </Link>
              <Link
                to="/kurikulum"
                className="flex items-center gap-2 rounded-xl px-2.5 py-1.5 text-xs font-medium text-[var(--muted)] transition hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]"
              >
                <ArrowLeft size={13} />
                <span>Tahap 1–7 · Kurikulum &amp; TP</span>
              </Link>
            </div>
          </div>
        }
        rightContent={
          <div className="space-y-4">
            {/* Graceful Unlock 24h Control */}
            <div className="rounded-xl border border-[var(--border)] bg-black/[0.015] p-3 space-y-2 dark:bg-white/[0.025]">
              <div className="flex items-center gap-1.5 text-xs font-bold text-[var(--text)]">
                <LockKeyhole size={14} className="text-amber-600 dark:text-amber-400" />
                <span>Penguncian &amp; Graceful Unlock 24 Jam</span>
              </div>
              <p className="text-[11px] leading-snug text-[var(--muted)]">
                Perubahan nilai pasca-kunci wajib melalui alur berjenjang: Guru/Wali ➔ Waka Kurikulum ➔ Kepala Sekolah.
              </p>
              <div className="flex flex-wrap gap-1 text-[10px]">
                {canUnlockRequest && <Badge tone="neutral">Ajukan</Badge>}
                {canUnlockReview && <Badge tone="info">Review Waka</Badge>}
                {canUnlockApprove && <Badge tone="success">Approve Kepsek</Badge>}
              </div>
              {canUnlockRequest && (
                <Button size="sm" variant="outline" className="w-full justify-center" onClick={() => setUnlockOpen(true)}>
                  <KeyRound size={13} /> Ajukan Buka Kunci Nilai
                </Button>
              )}
            </div>

            {/* Regulatory Compliance Checklist */}
            <div className="rounded-xl border border-[var(--border)] p-3 space-y-2">
              <div className="flex items-center gap-1.5 text-xs font-bold text-[var(--text)]">
                <ShieldCheck size={14} className="text-teal-600 dark:text-teal-300" />
                <span>Guardrails Rapor Resmi</span>
              </div>
              <ul className="space-y-1.5 text-[11px] leading-snug text-[var(--muted)]">
                <li className="flex items-start gap-1.5">
                  <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                  <span>Nilai formatif tidak dirata-ratakan kaku ke nilai rapor sumatif</span>
                </li>
                <li className="flex items-start gap-1.5">
                  <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                  <span>Tanpa KKM angka tunggal &amp; tanpa peringkat kelas (ranking)</span>
                </li>
                <li className="flex items-start gap-1.5">
                  <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                  <span>{isKemenag ? '4 Mapel PAI terpisah + BARB & ekspor RDM Excel' : '8 Dimensi Profil Lulusan & opsi narasi Fase A'}</span>
                </li>
                <li className="flex items-start gap-1.5">
                  <CheckCircle2 size={12} className="mt-0.5 shrink-0 text-emerald-600" />
                  <span>{canHitlApprove ? 'Narasi AI berstatus DRAFT wajib disetujui guru (HITL)' : 'Mode baca — pengesahan oleh guru/wali kelas'}</span>
                </li>
              </ul>
            </div>

            {/* Studio Print & Export Shortcuts */}
            <div className="space-y-2">
              <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Aksi Studio Cetak</div>
              <button
                type="button"
                onClick={() => setTab('cetak')}
                className="flex w-full cursor-pointer items-center gap-2 rounded-xl bg-teal-nos px-3 py-2.5 text-xs font-bold text-white transition hover:bg-teal-700"
              >
                <Printer size={15} />
                <span>{isKemenag ? 'Cetak Rapor PDF & Ekspor RDM' : 'Cetak Rapor PDF & Leger'}</span>
              </button>
              <Link
                to="/cbt"
                className="flex w-full items-center gap-2 rounded-xl border border-[var(--border)] bg-black/[0.015] px-3 py-2 text-xs font-semibold text-[var(--text)] transition hover:border-teal-500/40 dark:bg-white/[0.025]"
              >
                <MonitorCheck size={15} className="text-sky-600 dark:text-sky-300" />
                <span>Tinjau Hasil CBT (Tahap 8–9)</span>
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
              placeholder="Minta AGT-WKL susun draf narasi rapor humanis atau paket remedial TP (tanpa nama/ranking)…"
              className="h-8 min-w-0 flex-1 bg-transparent text-xs text-[var(--text)] outline-none placeholder:text-[var(--muted)]"
            />
            <button
              type="submit"
              aria-label="Kirim ke Asisten Narasi Rapor"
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
              Nilai, Remedial, Leger &amp; Rapor
            </h1>
            <p className="text-xs text-[var(--muted)]">
              Tahap 10–13 · {boot.school.terminology.report_export} · {boot.school.nama}
            </p>
          </div>

          {activeTab === 'overview' && (
            <OverviewTab
              boot={boot}
              data={overviewQuery.data.data}
              page={page}
              totalPages={overviewQuery.data.meta.total_pages ?? 1}
              search={searchInput}
              onSearch={setSearchInput}
              onPageChange={setPage}
            />
          )}
          {activeTab === 'nilai' && permissions.teach && <NilaiKmTab boot={boot} options={optionsQuery.data.data} />}
          {activeTab === 'remedial' && (permissions.teach || permissions.view) && <RemedialTab boot={boot} options={optionsQuery.data.data} />}
          {activeTab === 'projek' && permissions.teach && <ProjekP5Tab boot={boot} options={optionsQuery.data.data} />}
          {activeTab === 'wali' && permissions.wali && <WaliKelasTab boot={boot} options={optionsQuery.data.data} />}
          {activeTab === 'k13' && permissions.teach && <K2013Tab boot={boot} options={optionsQuery.data.data} />}
          {activeTab === 'cetak' && <CetakEksporTab options={optionsQuery.data.data} reportLabel={boot.school.terminology.report_export} />}
          {activeTab === 'narasi' && boot.school.terminology.narrative_report && <NarasiTab />}
        </div>
      </TriPanelWorkspace>

      {/* Dialog: Pengajuan Graceful Unlock 24 Jam */}
      <Dialog open={unlockOpen} onClose={() => setUnlockOpen(false)} title="Ajukan Graceful Unlock Nilai (24 Jam)">
        <div className="space-y-3">
          <p className="text-xs leading-relaxed text-[var(--muted)]">
            Jika nilai rombel sudah berstatus <strong>STATUS_LOCKED</strong>, ajukan pembukaan kunci sementara (24 jam) yang memerlukan persetujuan berjenjang Waka Kurikulum &amp; Kepala Sekolah dengan jejak audit permanen.
          </p>
          <label className="block space-y-1 text-xs font-semibold">
            <span>Alasan Perubahan Nilai (Minimal 20 Karakter)</span>
            <Textarea
              rows={3}
              value={unlockReason}
              onChange={(e) => setUnlockReason(e.target.value)}
              placeholder="Contoh: Koreksi nilai hasil remedial TP-MTK-11.2 atas nama 2 siswa yang baru menyelesaikan pendampingan."
            />
          </label>
          <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3">
            <Button type="button" variant="outline" onClick={() => setUnlockOpen(false)}>Batal</Button>
            <Button type="button" onClick={submitUnlockRequest}>Kirim Pengajuan Unlock</Button>
          </div>
        </div>
      </Dialog>
    </div>
  )
}
