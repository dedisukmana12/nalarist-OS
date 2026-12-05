import { useMemo, useState } from 'react'
import { Link, useOutletContext } from 'react-router-dom'
import {
  ArrowRight, ChevronDown, ChevronUp, LayoutGrid, Search, Settings, Sparkles, Volume2, VolumeX,
} from 'lucide-react'
import type { BootstrapData } from '../../types/api'
import type { SettingsModalTab } from '../../app/SettingsModal'
import { availableNavigation, type AvailableNavigationItem } from '../../app/navigation'
import { canAccessModule } from '../../app/permissions'
import { terminologyFor } from '../../lib/terminology'

type LauncherContext = {
  openSearch: () => void
  openSettings?: (tab?: SettingsModalTab) => void
}

function property(value: unknown, key: string): unknown {
  if (typeof value !== 'object' || value === null) return undefined
  return Object.entries(value).find(([name]) => name === key)?.[1]
}

function textProperty(sources: unknown[], keys: string[]): string {
  for (const source of sources) {
    for (const key of keys) {
      const value = property(source, key)
      if (typeof value === 'string' && value.trim()) return value.trim()
    }
  }
  return ''
}

function setupIncomplete(boot: BootstrapData): boolean {
  const setup = property(boot, 'setup') ?? property(boot.school, 'setup')
  const completeValues = [
    property(boot, 'setup_complete'),
    property(boot, 'setup_completed'),
    property(boot.school, 'setup_complete'),
    property(boot.school, 'setup_completed'),
    property(setup, 'complete'),
    property(setup, 'completed'),
    property(setup, 'is_complete'),
  ]
  if (completeValues.some((value) => value === false || value === 0 || value === '0')) return true

  const completedSteps = property(setup, 'completed_steps') ?? property(setup, 'steps_completed')
  const totalSteps = property(setup, 'total_steps') ?? property(setup, 'steps_total')
  if (typeof completedSteps === 'number' && completedSteps < 5) return true
  if (typeof totalSteps === 'number' && totalSteps >= 5 && typeof completedSteps === 'number' && completedSteps < totalSteps) return true
  const status = property(setup, 'status') ?? property(boot.school, 'setup_status')
  return typeof status === 'string' && ['pending', 'incomplete', 'belum_selesai'].includes(status.toLowerCase())
}

function readRecentPaths(): string[] {
  try {
    const raw = localStorage.getItem('nos.recentModules')
    if (!raw) return []
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed.filter((p): p is string => typeof p === 'string') : []
  } catch {
    return []
  }
}

const PRIORITY_PATHS = ['/eksekutif', '/presensi', '/kurikulum', '/cbt', '/rapor', '/keuangan', '/master', '/operasional']

export default function HomeLauncherPage({ boot }: { boot: BootstrapData }) {
  const { openSearch, openSettings } = useOutletContext<LauncherContext>()
  const [briefingCollapsed, setBriefingCollapsed] = useState(false)
  const [speaking, setSpeaking] = useState(false)

  const allItems = useMemo(() => availableNavigation(boot), [boot])
  const canSettings = canAccessModule(boot, 'settings')
  const terms = terminologyFor(
    textProperty([boot.school], ['jenjang', 'level']) || 'sd',
    textProperty([boot.school], ['network', 'jaringan']) || 'umum',
  )

  const greeting = new Date().getHours() < 11
    ? 'Selamat pagi'
    : new Date().getHours() < 15
      ? 'Selamat siang'
      : new Date().getHours() < 18
        ? 'Selamat sore'
        : 'Selamat malam'
  const setupTodo = setupIncomplete(boot)
  const roleLabel = boot.user.jabatan?.label ?? boot.user.role

  // Limit home screen to at most 6 calm, focused cards (recent + priority)
  const quickItems = useMemo<AvailableNavigationItem[]>(() => {
    const nonSettings = allItems.filter((i) => i.path !== '/pengaturan')
    const byPath = new Map(nonSettings.map((i) => [i.path, i]))
    const picked: AvailableNavigationItem[] = []
    const seen = new Set<string>()

    const push = (item?: AvailableNavigationItem) => {
      if (!item || seen.has(item.path) || picked.length >= 6) return
      seen.add(item.path)
      picked.push(item)
    }

    for (const p of readRecentPaths()) push(byPath.get(p))
    for (const p of PRIORITY_PATHS) push(byPath.get(p))
    for (const item of nonSettings) push(item)
    return picked
  }, [allItems])

  const briefingText = `${greeting}, ${boot.user.nama}. Anda masuk sebagai ${roleLabel} di ${boot.school.nama}. Pilih salah satu tugas utama di bawah, gunakan pencarian cepat, atau buka App Launcher 9-titik di kanan atas untuk mengakses ${allItems.length} modul yang tersedia.`

  const toggleSpeak = () => {
    if (typeof window === 'undefined' || !('speechSynthesis' in window)) return
    if (speaking) {
      window.speechSynthesis.cancel()
      setSpeaking(false)
      return
    }
    window.speechSynthesis.cancel()
    const utter = new SpeechSynthesisUtterance(briefingText)
    utter.lang = 'id-ID'
    utter.rate = 1.02
    utter.onend = () => setSpeaking(false)
    utter.onerror = () => setSpeaking(false)
    setSpeaking(true)
    window.speechSynthesis.speak(utter)
  }

  return (
    <section className="mx-auto w-full max-w-4xl space-y-6 py-2">
      {/* Calm Greeting Header */}
      <div className="space-y-1">
        <div className="text-xs font-semibold text-teal-700 dark:text-teal-300">
          {roleLabel} <span aria-hidden="true">·</span> {boot.school.nama}
        </div>
        <h1 className="text-2xl font-bold tracking-tight text-[var(--text)] sm:text-3xl">
          {greeting}, {boot.user.nama}
        </h1>
      </div>

      {/* Collapsible Summary / Morning Briefing Card (max ~20% viewport) */}
      <div className="rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4 shadow-sm">
        <div className="flex items-center justify-between gap-2">
          <div className="flex items-center gap-2 text-xs font-bold text-[var(--text)]">
            <Sparkles size={15} className="text-teal-600 dark:text-teal-300" />
            <span>Ringkasan Ruang Kerja</span>
          </div>
          <div className="flex items-center gap-1">
            <button
              type="button"
              onClick={toggleSpeak}
              aria-label={speaking ? 'Hentikan suara ringkasan' : 'Bacakan ringkasan'}
              className="inline-flex cursor-pointer items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-semibold text-[var(--muted)] transition hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10"
            >
              {speaking ? <VolumeX size={13} /> : <Volume2 size={13} />}
              <span>{speaking ? 'Berhenti' : 'Dengar'}</span>
            </button>
            <button
              type="button"
              onClick={() => setBriefingCollapsed((v) => !v)}
              aria-label={briefingCollapsed ? 'Buka ringkasan' : 'Lipat ringkasan'}
              className="inline-flex cursor-pointer items-center gap-1 rounded-full px-2 py-1 text-[11px] font-semibold text-[var(--muted)] transition hover:bg-black/5 dark:hover:bg-white/10"
            >
              {briefingCollapsed ? <ChevronDown size={14} /> : <ChevronUp size={14} />}
              <span>{briefingCollapsed ? 'Buka' : 'Lipat'}</span>
            </button>
          </div>
        </div>

        {!briefingCollapsed && (
          <div className="mt-2.5 space-y-3">
            <p className="text-xs leading-relaxed text-[var(--muted)]">
              Seluruh <strong>{allItems.length} modul</strong> kini tertata rapi di balik tombol <strong>9-titik (App Launcher)</strong> di pojok kanan atas dan bilah pencarian cepat, agar layar kerja Anda tetap lega dan fokus.
            </p>
            <div className="flex flex-wrap gap-2">
              <button
                type="button"
                onClick={openSearch}
                className="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-[var(--border)] bg-black/[0.02] px-3 py-1.5 text-xs font-semibold text-[var(--text)] transition hover:border-teal-500/40 dark:bg-white/[0.03]"
              >
                <Search size={13} className="text-teal-600 dark:text-teal-300" />
                <span>Cari Cepat (Ctrl+K)</span>
              </button>
              {canSettings && openSettings && (
                <button
                  type="button"
                  onClick={() => openSettings('profil')}
                  className="inline-flex cursor-pointer items-center gap-1.5 rounded-full border border-[var(--border)] bg-black/[0.02] px-3 py-1.5 text-xs font-semibold text-[var(--text)] transition hover:border-teal-500/40 dark:bg-white/[0.03]"
                >
                  <Settings size={13} className="text-teal-600 dark:text-teal-300" />
                  <span>Pengaturan Lembaga</span>
                </button>
              )}
              {setupTodo && canSettings && (
                <Link
                  to="/pengaturan?tab=setup"
                  className="inline-flex items-center gap-1.5 rounded-full bg-amber-500/15 px-3 py-1.5 text-xs font-semibold text-amber-700 transition hover:bg-amber-500/20 dark:text-amber-300"
                >
                  <span>Lanjutkan Setup Sekolah</span>
                  <ArrowRight size={13} />
                </Link>
              )}
            </div>
          </div>
        )}
      </div>

      {/* Focused Quick Access (Max 6 cards — No Icon Jungle) */}
      <div className="space-y-3">
        <div className="flex items-center justify-between">
          <h2 className="text-xs font-bold uppercase tracking-wider text-[var(--muted)]">
            Akses Cepat &amp; Terakhir Dibuka
          </h2>
          <span className="inline-flex items-center gap-1.5 text-[11px] text-[var(--muted)]">
            <LayoutGrid size={13} />
            <span>Modul lain di ikon 9-titik kanan atas</span>
          </span>
        </div>

        <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
          {quickItems.map((item) => {
            const Icon = item.icon
            const subtitle = item.path === '/master'
              ? `${terms.student}, ${terms.educator}, dan ${terms.class}`
              : item.description
            return (
              <Link
                key={item.path}
                to={item.path}
                className="group flex items-start gap-3.5 rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-4 transition hover:border-teal-500/40 hover:shadow-sm"
              >
                <span className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-teal-500/10 text-teal-700 transition group-hover:bg-teal-nos group-hover:text-white dark:text-teal-300">
                  <Icon size={19} />
                </span>
                <div className="min-w-0 flex-1">
                  <div className="truncate text-sm font-bold text-[var(--text)]">{item.label}</div>
                  <p className="mt-0.5 line-clamp-2 text-xs leading-snug text-[var(--muted)]">{subtitle}</p>
                </div>
              </Link>
            )
          })}
        </div>
      </div>
    </section>
  )
}
