import { useEffect, useMemo, useRef, useState } from 'react'
import { Link, Outlet, useLocation } from 'react-router-dom'
import { ArrowLeft, LogOut, Search } from 'lucide-react'
import type { BootstrapData } from '../types/api'
import { cn } from '../lib/utils'
import CommandPalette from './CommandPalette'
import WaffleLauncher from './WaffleLauncher'
import SettingsDropdown from './SettingsDropdown'
import SettingsModal, { type SettingsModalTab } from './SettingsModal'
import { availableNavigation } from './navigation'
import { canAccessModule } from './permissions'
import { RyuWidget } from '../features/ai'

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

function initialsFromName(name: string): string {
  const parts = name.trim().split(/\s+/).filter(Boolean)
  if (parts.length === 0) return 'U'
  if (parts.length === 1) return parts[0].slice(0, 2).toUpperCase()
  return `${parts[0][0]}${parts[parts.length - 1][0]}`.toUpperCase()
}

export default function AppShell({ boot }: { boot: BootstrapData }) {
  const location = useLocation()
  const [paletteOpen, setPaletteOpen] = useState(false)
  const [profileOpen, setProfileOpen] = useState(false)
  const [settingsModalOpen, setSettingsModalOpen] = useState(false)
  const [settingsModalTab, setSettingsModalTab] = useState<SettingsModalTab>('profil')
  const [logoFailed, setLogoFailed] = useState(false)
  const [dark, setDark] = useState(document.documentElement.getAttribute('data-theme') === 'dark')
  const profileRef = useRef<HTMLDivElement>(null)
  const navigationItems = useMemo(() => availableNavigation(boot), [boot])
  const isHome = location.pathname.replace(/\/+$/, '') === ''
  const canSettings = canAccessModule(boot, 'settings')

  const openSettingsAt = (tab: SettingsModalTab = 'profil') => {
    if (!canSettings) return
    setSettingsModalTab(tab)
    setSettingsModalOpen(true)
  }

  useEffect(() => {
    setProfileOpen(false)
  }, [location.pathname])

  useEffect(() => {
    const handleShortcut = (event: KeyboardEvent) => {
      if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
        event.preventDefault()
        setPaletteOpen((current) => !current)
        return
      }
      if (event.key === '/' && !event.ctrlKey && !event.metaKey && !event.altKey) {
        const target = event.target as HTMLElement | null
        const tag = target?.tagName?.toLowerCase()
        if (tag === 'input' || tag === 'textarea' || tag === 'select' || target?.isContentEditable) return
        event.preventDefault()
        setPaletteOpen(true)
      }
    }
    window.addEventListener('keydown', handleShortcut)
    return () => window.removeEventListener('keydown', handleShortcut)
  }, [])

  useEffect(() => {
    if (!profileOpen) return
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setProfileOpen(false)
    }
    const onPointerDown = (e: MouseEvent) => {
      if (profileRef.current && !profileRef.current.contains(e.target as Node)) {
        setProfileOpen(false)
      }
    }
    window.addEventListener('keydown', onKeyDown)
    window.addEventListener('mousedown', onPointerDown)
    return () => {
      window.removeEventListener('keydown', onKeyDown)
      window.removeEventListener('mousedown', onPointerDown)
    }
  }, [profileOpen])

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
  const roleLabel = boot.user.jabatan?.label ?? boot.user.role
  const initials = initialsFromName(boot.user.nama || boot.user.username || 'U')
  const logoSrc = !logoFailed && boot.school.logo ? boot.school.logo : '/app/nos-icon.svg'

  const activeNav = navigationItems.find((it) => it.path === location.pathname)

  return (
    <div className="flex min-h-screen flex-col">
      <a
        href="#main-content"
        className="sr-only focus:not-sr-only focus:absolute focus:z-[100] focus:left-4 focus:top-4 focus:rounded-lg focus:bg-teal-nos focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white focus:outline-none focus:ring-2 focus:ring-white"
      >
        Langsung ke konten utama
      </a>
      <header className="sticky top-0 z-30 flex h-14 items-center gap-2 border-b border-[var(--border)] bg-[var(--surface)]/95 px-3 backdrop-blur md:gap-4 md:px-5">
        {/* Left: Logo + School / Active Context (NotebookLM style) */}
        <div className="flex min-w-0 shrink-0 items-center gap-2">
          {!isHome && (
            <Link
              to="/"
              className="inline-flex h-8 w-8 items-center justify-center rounded-full text-[var(--muted)] transition hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10"
              title="Kembali ke Beranda"
              aria-label="Kembali ke Beranda"
            >
              <ArrowLeft size={17} />
            </Link>
          )}
          <Link to="/" className="flex min-w-0 items-center gap-2.5 rounded-xl py-1 pr-2 transition hover:opacity-90">
            <img
              src={logoSrc}
              alt={boot.school.nama_aplikasi || 'NOS'}
              onError={() => setLogoFailed(true)}
              className="h-8 w-8 shrink-0 rounded-lg object-contain"
            />
            <div className="min-w-0 max-w-52 leading-tight">
              <div className="truncate text-sm font-bold text-[var(--text)]">
                {activeNav ? activeNav.label : (boot.school.nama_aplikasi || 'NOS')}
              </div>
              <div className="truncate text-[11px] text-[var(--muted)]">{boot.school.nama}</div>
            </div>
          </Link>
        </div>

        {/* Center: Universal Omnibox */}
        <div className="flex flex-1 justify-center px-1">
          <button
            type="button"
            onClick={() => setPaletteOpen(true)}
            className="flex h-9 w-full max-w-md cursor-pointer items-center gap-2 rounded-full border border-[var(--border)] bg-black/[0.025] px-3.5 text-xs text-[var(--muted)] transition hover:border-teal-500/40 hover:bg-black/[0.04] dark:bg-white/[0.04] dark:hover:bg-white/[0.06]"
            aria-label="Universal Omnibox (Tekan / atau Ctrl+K)"
          >
            <Search size={15} className="shrink-0" />
            <span className="flex-1 truncate text-left">Cari modul, fitur, atau pengaturan…</span>
            <kbd className="hidden rounded border border-[var(--border)] px-1.5 py-0.5 text-[10px] font-semibold md:inline">/</kbd>
            <kbd className="hidden rounded border border-[var(--border)] px-1.5 py-0.5 text-[10px] font-semibold lg:inline">Ctrl K</kbd>
          </button>
        </div>

        {/* Right: Period Pill, Settings Dropdown (⚙️), 9-Dot Waffle (:::), Avatar */}
        <div className="flex shrink-0 items-center gap-1 sm:gap-1.5">
          <span className="hidden max-w-44 truncate rounded-full border border-[var(--border)] bg-black/[0.02] px-2.5 py-1 text-[11px] font-semibold text-[var(--muted)] xl:inline dark:bg-white/[0.04]">
            {periodLabel}
          </span>

          <SettingsDropdown
            canSettings={canSettings}
            dark={dark}
            onToggleTheme={toggleTheme}
            onOpenSettingsModal={() => openSettingsAt('profil')}
            onOpenSearch={() => setPaletteOpen(true)}
          />

          <WaffleLauncher items={navigationItems} />

          {/* Profile Avatar Popover */}
          <div ref={profileRef} className="relative ml-0.5">
            <button
              type="button"
              onClick={() => setProfileOpen((v) => !v)}
              aria-label="Profil Pengguna"
              aria-expanded={profileOpen}
              title={`${boot.user.nama} (${roleLabel})`}
              className="flex h-8 w-8 cursor-pointer items-center justify-center rounded-full bg-teal-nos text-xs font-bold text-white ring-2 ring-teal-500/30 transition hover:ring-teal-500/60"
            >
              {initials}
            </button>

            {profileOpen && (
              <div
                role="dialog"
                aria-label="Menu Profil"
                className="absolute right-0 top-11 z-50 w-64 rounded-2xl border border-[var(--border)] bg-[var(--surface)] p-3 shadow-xl"
              >
                <div className="border-b border-[var(--border)] pb-2.5">
                  <div className="truncate text-sm font-bold text-[var(--text)]">{boot.user.nama}</div>
                  <div className="truncate text-xs text-[var(--muted)]">{roleLabel}</div>
                  <div className="mt-1 truncate text-[11px] font-medium text-teal-700 dark:text-teal-300">{boot.school.nama}</div>
                  <div className="mt-0.5 truncate text-[11px] text-[var(--muted)] xl:hidden">{periodLabel}</div>
                </div>
                <div className="pt-2">
                  <a
                    href="/auth/logout"
                    className={cn(
                      'flex w-full items-center gap-2 rounded-xl px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-500/10',
                    )}
                  >
                    <LogOut size={15} />
                    <span>Keluar dari Sesi</span>
                  </a>
                </div>
              </div>
            )}
          </div>
        </div>
      </header>

      <main id="main-content" className={cn('mx-auto flex w-full flex-1', isHome ? 'max-w-[1600px] p-2 md:p-2.5' : 'max-w-7xl p-3 md:p-4')}>
        <div className="min-w-0 flex-1">
          <Outlet context={{ openSearch: () => setPaletteOpen(true), openSettings: openSettingsAt }} />
        </div>
      </main>

      <CommandPalette
        open={paletteOpen}
        onClose={() => setPaletteOpen(false)}
        items={navigationItems}
        onOpenSettingsTab={canSettings ? openSettingsAt : undefined}
      />

      {canSettings && (
        <SettingsModal
          open={settingsModalOpen}
          initialTab={settingsModalTab}
          onClose={() => setSettingsModalOpen(false)}
          boot={boot}
        />
      )}

      <RyuWidget />
    </div>
  )
}
