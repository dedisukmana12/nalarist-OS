import { Link, useOutletContext } from 'react-router-dom'
import { Search, Sparkles } from 'lucide-react'
import type { BootstrapData } from '../../types/api'
import { availableNavigation, type AvailableNavigationItem } from '../../app/navigation'
import { terminologyFor } from '../../lib/terminology'

type LauncherContext = { openSearch: () => void }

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

function launcherLabel(item: AvailableNavigationItem, organizationLabel: string): string {
  const labels: Record<string, string> = {
    '/eksekutif': 'Eksekutif & EWS',
    '/master': 'Data Master',
    '/presensi': 'Presensi & KBM',
    '/elearning': 'E-Learning & Jadwal',
    '/kurikulum': 'Kurikulum',
    '/cbt': 'CBT Ujian',
    '/rapor': 'Rapor',
    '/keuangan': 'Keuangan',
    '/keuangan-institusi': 'Keuangan Institusi',
    '/ai-studio': 'Studio AI',
    '/bk': 'BK & TPPK',
    '/kesiswaan': organizationLabel,
    '/perpustakaan': 'Perpustakaan',
    '/sarpras': 'Sarpras',
    '/humas': 'Humas',
    '/sdm': 'SDM GTK',
    '/operasional': 'Operasional',
    '/webprofile': 'Website Sekolah',
    '/users': 'Akun Pengguna',
    '/pengaturan': 'Pengaturan',
  }
  return labels[item.path] ?? item.label
}

function launcherSubtitle(item: AvailableNavigationItem, terms: ReturnType<typeof terminologyFor>): string {
  if (item.path === '/master') return `${terms.student}, ${terms.educator}, dan ${terms.class}`
  if (item.path === '/kurikulum') return terms.curriculum_document
  if (item.path === '/rapor') return terms.report_export
  return item.description
}

const groupColors: Record<string, string> = {
  persiapan: 'bg-sky-500/10 text-sky-700 ring-sky-500/10 dark:text-sky-300',
  operasional: 'bg-emerald-500/10 text-emerald-700 ring-emerald-500/10 dark:text-emerald-300',
  evaluasi: 'bg-violet-500/10 text-violet-700 ring-violet-500/10 dark:text-violet-300',
  'tata-kelola': 'bg-amber-500/10 text-amber-700 ring-amber-500/10 dark:text-amber-300',
  pimpinan: 'bg-rose-500/10 text-rose-700 ring-rose-500/10 dark:text-rose-300',
}

export default function HomeLauncherPage({ boot }: { boot: BootstrapData }) {
  const { openSearch } = useOutletContext<LauncherContext>()
  const items = availableNavigation(boot)
  const terms = terminologyFor(
    textProperty([boot.school], ['jenjang', 'level']) || 'sd',
    textProperty([boot.school], ['network', 'jaringan']) || 'umum',
  )
  const organizationLabel = terms.student_organization === 'Kegiatan Siswa'
    ? terms.student_organization
    : `Kesiswaan & ${terms.student_organization}`
  const greeting = new Date().getHours() < 11 ? 'Selamat pagi' : new Date().getHours() < 15 ? 'Selamat siang' : new Date().getHours() < 18 ? 'Selamat sore' : 'Selamat malam'
  const setupTodo = setupIncomplete(boot)

  return (
    <section className="mx-auto w-full max-w-6xl">
      <div className="mb-7 flex flex-col gap-5 lg:mb-9 lg:flex-row lg:items-end lg:justify-between">
        <div className="min-w-0">
          <div className="mb-1 text-sm font-semibold text-[var(--muted)]">{greeting}, {boot.user.nama}</div>
          <h1 className="text-2xl font-black tracking-tight text-[var(--text)] sm:text-3xl">Apa yang ingin Anda kerjakan?</h1>
          <p className="mt-1 text-sm text-[var(--muted)]">
            {boot.user.jabatan?.label ?? boot.user.role} <span aria-hidden="true">·</span> {boot.school.nama}
          </p>
        </div>
        <button
          type="button"
          onClick={openSearch}
          aria-label="Cari cepat fitur, tekan Ctrl+K"
          aria-keyshortcuts="Control+K"
          className="flex w-full cursor-pointer items-center gap-3 rounded-xl border border-[var(--border)] bg-[var(--surface)] px-4 py-3 text-left text-sm text-[var(--muted)] shadow-sm transition hover:border-teal-500/40 hover:shadow-md lg:max-w-sm"
        >
          <Search size={18} className="shrink-0 text-teal-700 dark:text-teal-300" />
          <span className="flex-1">Cari Cepat Fitur</span>
          <kbd className="rounded-md border border-[var(--border)] bg-black/[0.02] px-2 py-1 text-[10px] font-semibold dark:bg-white/[0.03]">Ctrl K</kbd>
        </button>
      </div>

      {setupTodo && (
        <Link
          to="/pengaturan"
          className="mb-5 inline-flex items-center gap-2 rounded-full border border-amber-500/20 bg-amber-500/10 px-3 py-1.5 text-xs font-semibold text-amber-800 transition hover:bg-amber-500/15 dark:text-amber-200"
        >
          <Sparkles size={14} />
          Setup sekolah belum selesai · Lanjutkan
        </Link>
      )}

      {items.length > 0 ? (
        <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6">
          {items.map((item) => {
            const Icon = item.icon
            const color = groupColors[item.groupKey] ?? groupColors.persiapan
            return (
              <Link
                key={item.path}
                to={item.path.replace(/^\//, '')}
                className="group flex min-h-40 flex-col items-center rounded-2xl border border-[var(--border)] bg-[var(--surface)] px-3 py-4 text-center shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-teal-500/30 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
                aria-label={`${launcherLabel(item, organizationLabel)}: ${item.description}`}
              >
                <span className={`mb-3 grid h-16 w-16 place-items-center rounded-2xl ring-1 transition group-hover:scale-105 ${color}`}>
                  <Icon size={29} strokeWidth={1.8} />
                </span>
                <span className="text-sm font-bold leading-snug text-[var(--text)]">{launcherLabel(item, organizationLabel)}</span>
                <span className="mt-1 line-clamp-2 text-[11px] leading-snug text-[var(--muted)]">{launcherSubtitle(item, terms)}</span>
              </Link>
            )
          })}
        </div>
      ) : (
        <div className="rounded-2xl border border-dashed border-[var(--border)] px-6 py-12 text-center text-sm text-[var(--muted)]">
          Belum ada fitur yang tersedia untuk akun ini.
        </div>
      )}
    </section>
  )
}
