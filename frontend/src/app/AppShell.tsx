import { useEffect, useMemo, useState } from 'react'
import { NavLink, Outlet, useLocation } from 'react-router-dom'
import { ChevronDown, ExternalLink, Home, LayoutGrid, Menu, Moon, Search, Sun, X } from 'lucide-react'
import type { BootstrapData } from '../types/api'
import { cn } from '../lib/utils'
import CommandPalette from './CommandPalette'
import { availableNavigation, navigationForLocation, navigationGroups } from './navigation'

export default function AppShell({ boot }: { boot: BootstrapData }) {
  const location = useLocation()
  const [open, setOpen] = useState(() => (typeof window !== 'undefined' ? window.innerWidth >= 768 : true))
  const [paletteOpen, setPaletteOpen] = useState(false)
  const [dark, setDark] = useState(document.documentElement.getAttribute('data-theme') === 'dark')
  const navigationItems = useMemo(() => availableNavigation(boot), [boot])
  const activeItems = navigationForLocation(navigationItems, location.pathname)
  const activeGroupKey = activeItems[0]?.groupKey ?? ''
  const [expanded, setExpanded] = useState<Set<string>>(() => new Set(activeGroupKey ? [activeGroupKey] : []))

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

  useEffect(() => {
    if (!activeGroupKey) return
    setExpanded((current) => {
      if (current.has(activeGroupKey)) return current
      const next = new Set(current)
      next.add(activeGroupKey)
      return next
    })
  }, [activeGroupKey])

  const toggleTheme = () => {
    const next = !dark
    setDark(next)
    document.documentElement.setAttribute('data-theme', next ? 'dark' : 'light')
    try { localStorage.setItem('nos.theme', next ? 'dark' : 'light') } catch { /* ignore */ }
  }

  const closeMobile = () => { if (window.innerWidth < 768) setOpen(false) }
  const toggleGroup = (key: string) => setExpanded((current) => {
    const next = new Set(current)
    if (next.has(key)) next.delete(key)
    else next.add(key)
    return next
  })

  if (boot.user.role === 'siswa' || boot.user.role === 'orangtua') return <Outlet />

  const itemClass = 'flex items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-semibold transition'
  const inactiveItem = 'text-slate-700 dark:text-slate-200 hover:bg-black/5 dark:hover:bg-white/10'
  const visibleGroups = navigationGroups
    .map((group) => ({ ...group, items: navigationItems.filter((item) => item.groupKey === group.key) }))
    .filter((group) => group.items.length > 0)

  return (
    <div className="flex min-h-screen">
      {open && <div className="fixed inset-0 z-30 bg-black/40 md:hidden" onClick={() => setOpen(false)} />}
      <aside className={cn('fixed inset-y-0 left-0 z-40 md:static shrink-0 border-r border-[var(--border)] bg-[var(--surface)] transition-all duration-200', open ? 'w-72 translate-x-0' : 'w-0 -translate-x-full md:translate-x-0 overflow-hidden border-r-0')}>
        <div className="flex items-center justify-between gap-2 border-b border-[var(--border)] p-4">
          <div className="min-w-0">
            <div className="truncate font-extrabold text-emerald-nos dark:text-emerald-400">{boot.school.nama_aplikasi}</div>
            <div className="truncate text-xs text-[var(--muted)]">{boot.school.nama}</div>
          </div>
          <button onClick={() => setOpen(false)} aria-label="Tutup menu" className="cursor-pointer text-[var(--muted)] hover:text-[var(--text)] md:hidden"><X size={18} /></button>
        </div>
        <nav aria-label="Navigasi pipeline sekolah" className="h-[calc(100vh-73px)] space-y-1 overflow-y-auto p-3">
          {visibleGroups.map((group) => {
            const isExpanded = expanded.has(group.key)
            const isActive = activeGroupKey === group.key
            return (
              <div key={group.key} className="rounded-xl border border-transparent aria-[expanded=true]:border-[var(--border)] aria-[expanded=true]:bg-black/[0.015] dark:aria-[expanded=true]:bg-white/[0.02]">
                <button
                  type="button"
                  onClick={() => toggleGroup(group.key)}
                  aria-expanded={isExpanded}
                  className={cn('flex w-full cursor-pointer items-center gap-2 rounded-xl px-3 py-2.5 text-left transition hover:bg-black/5 dark:hover:bg-white/5', isActive && 'text-teal-700 dark:text-teal-300')}
                >
                  <span className="min-w-0 flex-1">
                    <span className="block text-[13px] font-extrabold">{group.label}</span>
                    <span className="block truncate text-[10px] text-[var(--muted)]">{group.description}</span>
                  </span>
                  <span className="rounded-full bg-teal-500/10 px-1.5 py-0.5 text-[10px] font-bold text-teal-700 dark:text-teal-300">{group.items.length}</span>
                  <ChevronDown size={15} className={cn('shrink-0 transition-transform', isExpanded && 'rotate-180')} />
                </button>
                {isExpanded && (
                  <div className="space-y-0.5 pb-2 pl-2 pr-1">
                    {group.items.map((item) => {
                      const Icon = item.icon
                      return (
                        <NavLink
                          key={item.path}
                          to={item.path.replace(/^\//, '')}
                          onClick={closeMobile}
                          className={({ isActive: linkActive }) => cn(itemClass, linkActive ? 'bg-teal-nos text-white shadow-sm' : inactiveItem)}
                        >
                          <Icon size={16} className="shrink-0" />
                          <span className="truncate">{item.label}</span>
                        </NavLink>
                      )
                    })}
                  </div>
                )}
              </div>
            )
          })}
          <a href="/dashboard" className={cn(itemClass, inactiveItem, 'mt-2 border-t border-[var(--border)] pt-3')}>
            <Home size={16} /> Tampilan Klasik <ExternalLink size={12} className="ml-auto opacity-60" />
          </a>
          <div className="px-3 pb-1 pt-3 text-[10px] font-semibold tracking-wide text-[var(--muted)]">NOS AI ENGINE • SCHOOL OPERATING SYSTEM</div>
        </nav>
      </aside>

      <div className="flex-1 min-w-0 flex flex-col">
        <header className="sticky top-0 z-20 flex items-center gap-2 border-b border-[var(--border)] bg-[var(--surface)]/95 px-3 py-2.5 backdrop-blur md:gap-3 md:px-4">
          <button onClick={() => setOpen(!open)} aria-label="Menu" className="cursor-pointer rounded-lg p-1.5 hover:bg-black/5 dark:hover:bg-white/10"><Menu size={20} /></button>
          <button
            type="button"
            onClick={() => setPaletteOpen(true)}
            className="group flex min-w-0 flex-1 items-center gap-2 rounded-lg border border-[var(--border)] bg-black/[0.02] px-2.5 py-1.5 text-left text-xs text-[var(--muted)] transition hover:border-teal-500/40 dark:bg-white/[0.03] sm:max-w-md"
            aria-label="Buka quick search Ctrl+K"
          >
            <Search size={15} className="shrink-0" />
            <span className="truncate">Cari menu atau fitur…</span>
            <kbd className="ml-auto hidden shrink-0 rounded border border-[var(--border)] px-1.5 py-0.5 text-[10px] sm:inline">Ctrl K</kbd>
          </button>
          <div className="ml-auto flex items-center gap-1.5 sm:gap-3">
            <span className="hidden rounded-full bg-teal-500/15 px-2.5 py-0.5 text-[11px] font-bold text-teal-700 dark:text-teal-300 lg:inline">{boot.tenant.code}</span>
            <button type="button" onClick={() => setPaletteOpen(true)} aria-label="App Launcher" title="App Launcher" className="cursor-pointer rounded-lg p-1.5 text-[var(--muted)] hover:bg-black/5 hover:text-teal-700 dark:hover:bg-white/10 dark:hover:text-teal-300"><LayoutGrid size={19} /></button>
            <div className="hidden text-right leading-tight sm:block">
              <div className="max-w-36 truncate text-sm font-bold">{boot.user.nama}</div>
              <div className="text-[11px] text-[var(--muted)]">{boot.user.jabatan?.label ?? boot.user.role}</div>
            </div>
            <button onClick={toggleTheme} aria-label="Ganti tema" className="cursor-pointer rounded-lg p-1.5 hover:bg-black/5 dark:hover:bg-white/10">{dark ? <Sun size={18} /> : <Moon size={18} />}</button>
          </div>
        </header>
        <main className="flex-1 p-4 md:p-6"><Outlet /></main>
      </div>

      <CommandPalette open={paletteOpen} onClose={() => setPaletteOpen(false)} items={navigationItems} />
    </div>
  )
}
