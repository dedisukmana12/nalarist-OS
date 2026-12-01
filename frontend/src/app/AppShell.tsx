import { useEffect, useMemo, useState } from 'react'
import { Link, Outlet, useLocation } from 'react-router-dom'
import { ArrowLeft, Home, LogOut, Moon, Search, Sun } from 'lucide-react'
import type { BootstrapData } from '../types/api'
import { cn } from '../lib/utils'
import CommandPalette from './CommandPalette'
import { availableNavigation } from './navigation'

function property(value: unknown, key: string): unknown {
  if (typeof value !== 'object' || value === null) return undefined
  return Object.entries(value).find(([name]) => name === key)?.[1]
}

function stringProperty(sources: unknown[], keys: string[]): string {
  for (const source of sources) {
    for (const key of keys) {
      const value = property(source, key)
      if (typeof value === 'string' && value.trim()) return value.trim()
    }
  }
  return ''
}

export default function AppShell({ boot }: { boot: BootstrapData }) {
  const location = useLocation()
  const [paletteOpen, setPaletteOpen] = useState(false)
  const [dark, setDark] = useState(document.documentElement.getAttribute('data-theme') === 'dark')
  const navigationItems = useMemo(() => availableNavigation(boot), [boot])
  const isHome = location.pathname.replace(/\/+$/, '') === '/'

  useEffect(() => {
    const handleShortcut = (event: KeyboardEvent) => {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault()
        setPaletteOpen((current) => !current)
      }
    }
    window.addEventListener('keydown', handleShortcut)
    return () => window.removeEventListener('keydown', handleShortcut)
  }, [])

  const toggleTheme = () => {
    const next = !dark
    setDark(next)
    document.documentElement.setAttribute('data-theme', next ? 'dark' : 'light')
    try { localStorage.setItem('nos.theme', next ? 'dark' : 'light') } catch { /* ignore */ }
  }

  if (boot.user.role === 'siswa' || boot.user.role === 'orangtua') return <Outlet />

  const periodSources = [
    property(boot, 'active_period'),
    property(boot, 'periode_aktif'),
    property(boot, 'period'),
    boot.school,
    boot,
  ]
  const tahunAjaran = stringProperty(periodSources, ['tahun_ajaran', 'tahun_pelajaran', 'nama_tp', 'tp'])
  const semester = stringProperty(periodSources, ['nama_smt', 'semester', 'smt'])
  const periodLabel = [tahunAjaran, semester].filter(Boolean).join(' • ') || 'TP / Semester'

  return (
    <div className="flex min-h-screen flex-col">
      <header className="sticky top-0 z-30 flex min-h-16 items-center gap-2 border-b border-[var(--border)] bg-[var(--surface)]/95 px-3 py-2 backdrop-blur md:gap-4 md:px-6">
        <div className="flex shrink-0 items-center gap-1.5">
          <Link
            to="/"
            className="inline-flex items-center gap-2 rounded-lg bg-teal-nos px-3 py-2 text-xs font-bold text-white transition hover:bg-teal-700 sm:text-sm"
          >
            <Home size={17} />
            <span className="hidden sm:inline">Menu Utama</span>
          </Link>
          {!isHome && (
            <Link
              to="/"
              className="inline-flex items-center gap-1 rounded-lg px-2.5 py-2 text-xs font-semibold text-[var(--muted)] transition hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10 sm:text-sm"
            >
              <ArrowLeft size={16} />
              <span className="hidden sm:inline">Kembali</span>
            </Link>
          )}
        </div>

        <Link to="/" className="min-w-0 flex-1 leading-tight">
          <div className="truncate text-sm font-extrabold text-emerald-nos dark:text-emerald-400">{boot.school.nama_aplikasi}</div>
          <div className="truncate text-[11px] text-[var(--muted)]">{boot.school.nama}</div>
        </Link>

        <div className="ml-auto flex shrink-0 items-center gap-1.5 sm:gap-3">
          <button
            type="button"
            onClick={() => setPaletteOpen(true)}
            className="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-[var(--border)] bg-black/[0.02] px-2.5 py-2 text-xs text-[var(--muted)] transition hover:border-teal-500/40 dark:bg-white/[0.03] sm:px-3"
            aria-label="Cari fitur (Ctrl+K)"
          >
            <Search size={16} />
            <span className="hidden sm:inline">Cari</span>
            <kbd className="hidden rounded border border-[var(--border)] px-1 py-0.5 text-[10px] md:inline">Ctrl K</kbd>
          </button>
          <span className="hidden max-w-48 truncate rounded-full bg-teal-500/10 px-2.5 py-1 text-[11px] font-bold text-teal-700 dark:text-teal-300 lg:inline">
            {periodLabel}
          </span>
          <div className="hidden max-w-40 text-right leading-tight sm:block">
            <div className="truncate text-sm font-bold">{boot.user.nama}</div>
            <div className="truncate text-[11px] text-[var(--muted)]">{boot.user.jabatan?.label ?? boot.user.role}</div>
          </div>
          <button type="button" onClick={toggleTheme} aria-label="Ganti tema" className="cursor-pointer rounded-lg p-2 hover:bg-black/5 dark:hover:bg-white/10">
            {dark ? <Sun size={18} /> : <Moon size={18} />}
          </button>
          <a
            href="/auth/logout"
            className={cn('inline-flex items-center gap-1.5 rounded-lg px-2.5 py-2 text-xs font-semibold text-[var(--muted)] transition hover:bg-red-500/10 hover:text-red-600 sm:text-sm')}
            aria-label="Keluar"
          >
            <LogOut size={17} />
            <span className="hidden sm:inline">Keluar</span>
          </a>
        </div>
      </header>

      <main className="mx-auto flex w-full max-w-7xl flex-1 p-4 md:p-7">
        <div className="min-w-0 flex-1">
          <Outlet context={{ openSearch: () => setPaletteOpen(true) }} />
        </div>
      </main>

      <CommandPalette open={paletteOpen} onClose={() => setPaletteOpen(false)} items={navigationItems} />
    </div>
  )
}
