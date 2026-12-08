import { useEffect, useMemo, useRef, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { LayoutGrid, Pin, Search, X } from 'lucide-react'
import type { AvailableNavigationItem } from './navigation'
import { cn } from '../lib/utils'

interface CycleGroupDef {
  key: string
  title: string
  subtitle: string
  paths: string[]
}

const CYCLE_GROUPS: CycleGroupDef[] = [
  {
    key: 'rutin',
    title: 'Rutin Harian & Mingguan',
    subtitle: 'Operasional KBM, presensi, kas harian, surat, & pastoral',
    paths: ['/presensi', '/elearning', '/kurikulum', '/ai-studio', '/bk', '/operasional', '/keuangan', '/keuangan-institusi', '/kesiswaan', '/perpustakaan', '/sdm'],
  },
  {
    key: 'periodik',
    title: 'Periodik (STS / SAS / Rapor / Mutu)',
    subtitle: 'Ujian CBT, rapor, evaluasi pimpinan, sarpras, & kemitraan',
    paths: ['/cbt', '/rapor', '/eksekutif', '/sarpras', '/humas'],
  },
  {
    key: 'awal-tahun',
    title: 'Fondasi & Awal Tahun Ajaran',
    subtitle: 'Data master, PPDB, referral, akun RBAC, & CMS publik (pengaturan lembaga di ⚙️)',
    paths: ['/master', '/users', '/ppdb', '/referral-saya', '/webprofile'],
  },
]

const RECENT_STORAGE_KEY = 'nos.recentModules'
const PINNED_STORAGE_KEY = 'nos.pinnedModules'

function readPathList(key: string): string[] {
  try {
    const raw = localStorage.getItem(key)
    if (!raw) return []
    const parsed = JSON.parse(raw)
    return Array.isArray(parsed) ? parsed.filter((p): p is string => typeof p === 'string') : []
  } catch {
    return []
  }
}

function recordRecentPath(path: string): void {
  if (!path || path === '/' || path === '/pengaturan') return
  try {
    const current = readPathList(RECENT_STORAGE_KEY).filter((p) => p !== path)
    localStorage.setItem(RECENT_STORAGE_KEY, JSON.stringify([path, ...current].slice(0, 6)))
  } catch {
    /* ignore storage errors */
  }
}

export default function WaffleLauncher({ items }: { items: AvailableNavigationItem[] }) {
  const [open, setOpen] = useState(false)
  const [filter, setFilter] = useState('')
  const [pinnedPaths, setPinnedPaths] = useState<string[]>(() => readPathList(PINNED_STORAGE_KEY))
  const location = useLocation()
  const containerRef = useRef<HTMLDivElement>(null)
  const searchRef = useRef<HTMLInputElement>(null)

  useEffect(() => {
    recordRecentPath(location.pathname)
    setOpen(false)
  }, [location.pathname])

  useEffect(() => {
    if (!open) {
      setFilter('')
      return
    }
    const timer = window.setTimeout(() => searchRef.current?.focus(), 20)
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') setOpen(false)
    }
    const onPointerDown = (e: MouseEvent) => {
      if (containerRef.current && !containerRef.current.contains(e.target as Node)) {
        setOpen(false)
      }
    }
    window.addEventListener('keydown', onKeyDown)
    window.addEventListener('mousedown', onPointerDown)
    return () => {
      window.clearTimeout(timer)
      window.removeEventListener('keydown', onKeyDown)
      window.removeEventListener('mousedown', onPointerDown)
    }
  }, [open])

  const togglePin = (path: string) => {
    setPinnedPaths((prev) => {
      const next = prev.includes(path) ? prev.filter((p) => p !== path) : [path, ...prev].slice(0, 6)
      try { localStorage.setItem(PINNED_STORAGE_KEY, JSON.stringify(next)) } catch { /* ignore */ }
      return next
    })
  }

  const itemByPath = useMemo(() => {
    const map = new Map<string, AvailableNavigationItem>()
    for (const item of items) map.set(item.path, item)
    return map
  }, [items])

  const pinnedItems = useMemo(() => {
    return pinnedPaths
      .map((p) => itemByPath.get(p))
      .filter((x): x is AvailableNavigationItem => Boolean(x))
  }, [itemByPath, pinnedPaths])

  const recentItems = useMemo(() => {
    return readPathList(RECENT_STORAGE_KEY)
      .filter((p) => !pinnedPaths.includes(p))
      .map((p) => itemByPath.get(p))
      .filter((x): x is AvailableNavigationItem => Boolean(x))
      .slice(0, 3)
  }, [itemByPath, open, pinnedPaths])

  const query = filter.trim().toLocaleLowerCase('id-ID')
  const filteredItems = useMemo(() => {
    if (!query) return items
    return items.filter((item) => [item.label, item.description, item.groupLabel, ...item.keywords]
      .join(' ')
      .toLocaleLowerCase('id-ID')
      .includes(query))
  }, [items, query])

  const groups = useMemo(() => {
    const mappedPaths = new Set<string>(['/pengaturan'])
    const grouped = CYCLE_GROUPS.map((group) => {
      const groupItems = group.paths
        .map((p) => itemByPath.get(p))
        .filter((x): x is AvailableNavigationItem => Boolean(x))
      groupItems.forEach((it) => mappedPaths.add(it.path))
      return { ...group, items: groupItems }
    }).filter((g) => g.items.length > 0)

    const unmapped = items.filter((it) => !mappedPaths.has(it.path))
    if (unmapped.length > 0) {
      grouped.push({ key: 'lainnya', title: 'Layanan Lainnya', subtitle: '', paths: [], items: unmapped })
    }
    return grouped
  }, [itemByPath, items])

  const renderTile = (item: AvailableNavigationItem, keyPrefix = '') => {
    const Icon = item.icon
    const active = location.pathname === item.path
    const isPinned = pinnedPaths.includes(item.path)
    return (
      <div key={`${keyPrefix}${item.path}`} className="group relative">
        <Link
          to={item.path}
          title={item.description}
          className={cn(
            'flex flex-col items-center gap-1.5 rounded-xl p-2 text-center transition',
            active
              ? 'bg-teal-500/12 text-teal-700 ring-1 ring-teal-500/30 dark:text-teal-300'
              : 'hover:bg-black/[0.04] dark:hover:bg-white/[0.05]',
          )}
        >
          <span className={cn(
            'flex h-8 w-8 items-center justify-center rounded-lg',
            isPinned ? 'bg-teal-500/10 text-teal-700 dark:text-teal-300' : 'bg-black/[0.04] text-[var(--text)] dark:bg-white/[0.06]',
          )}>
            <Icon size={16} />
          </span>
          <span className="line-clamp-2 text-[11px] font-medium leading-tight text-[var(--text)]">
            {item.label}
          </span>
        </Link>
        {item.path !== '/pengaturan' && (
          <button
            type="button"
            onClick={(e) => { e.preventDefault(); e.stopPropagation(); togglePin(item.path) }}
            aria-label={isPinned ? `Lepas sematan ${item.label}` : `Sematkan ${item.label}`}
            title={isPinned ? 'Lepas sematan' : 'Sematkan ke atas'}
            className={cn(
              'absolute right-1 top-1 cursor-pointer rounded-full p-1 transition',
              isPinned
                ? 'text-teal-600 opacity-100 dark:text-teal-300'
                : 'text-[var(--muted)] opacity-0 group-hover:opacity-100 hover:bg-black/5 dark:hover:bg-white/10',
            )}
          >
            <Pin size={10} className={isPinned ? 'fill-current' : ''} />
          </button>
        )}
      </div>
    )
  }

  return (
    <div ref={containerRef} className="relative">
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-label="Buka App Launcher (9-Titik)"
        aria-expanded={open}
        title="Semua Aplikasi NOS"
        className={cn(
          'inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full transition',
          open
            ? 'bg-teal-500/15 text-teal-700 dark:text-teal-300'
            : 'text-[var(--muted)] hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10',
        )}
      >
        <LayoutGrid size={19} />
      </button>

      {open && (
        <div
          role="dialog"
          aria-label="App Launcher"
          className="absolute right-0 top-11 z-50 w-[min(92vw,375px)] overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] shadow-xl"
        >
          {/* Mini Search Bar */}
          <div className="border-b border-[var(--border)] p-2.5">
            <div className="flex items-center gap-2 rounded-xl border border-[var(--border)] bg-black/[0.02] px-2.5 py-1.5 dark:bg-white/[0.03]">
              <Search size={14} className="shrink-0 text-[var(--muted)]" />
              <input
                ref={searchRef}
                value={filter}
                onChange={(e) => setFilter(e.target.value)}
                placeholder="Filter cepat modul…"
                aria-label="Filter modul di App Launcher"
                className="min-w-0 flex-1 bg-transparent text-xs text-[var(--text)] outline-none placeholder:text-[var(--muted)]"
              />
              {filter && (
                <button
                  type="button"
                  onClick={() => setFilter('')}
                  aria-label="Hapus filter"
                  className="cursor-pointer text-[var(--muted)] hover:text-[var(--text)]"
                >
                  <X size={13} />
                </button>
              )}
            </div>
          </div>

          <div className="nos-scroll max-h-[70vh] overflow-y-auto p-3.5 space-y-4">
            {query ? (
              filteredItems.length === 0 ? (
                <div className="py-6 text-center text-xs text-[var(--muted)]">
                  Tidak ada modul yang cocok dengan “{filter}”.
                </div>
              ) : (
                <div className="grid grid-cols-3 gap-1.5">
                  {filteredItems.map((it) => renderTile(it, 'flt-'))}
                </div>
              )
            ) : (
              <>
                {pinnedItems.length > 0 && (
                  <div>
                    <div className="mb-1.5 px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">
                      Disematkan (Favorit)
                    </div>
                    <div className="grid grid-cols-3 gap-1.5">
                      {pinnedItems.map((it) => renderTile(it, 'pin-'))}
                    </div>
                  </div>
                )}

                {recentItems.length > 0 && (
                  <div className={cn(pinnedItems.length > 0 && 'border-t border-[var(--border)] pt-3')}>
                    <div className="mb-1.5 px-1 text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">
                      Terakhir Dibuka
                    </div>
                    <div className="grid grid-cols-3 gap-1.5">
                      {recentItems.map((it) => renderTile(it, 'rec-'))}
                    </div>
                  </div>
                )}

                <div className={cn('space-y-4', (pinnedItems.length > 0 || recentItems.length > 0) && 'border-t border-[var(--border)] pt-3')}>
                  {groups.map((group) => (
                    <div key={group.key}>
                      <div className="mb-1.5 px-1">
                        <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">{group.title}</div>
                        {group.subtitle && <div className="text-[10px] text-[var(--muted)]/80">{group.subtitle}</div>}
                      </div>
                      <div className="grid grid-cols-3 gap-1.5">
                        {group.items.map((it) => renderTile(it))}
                      </div>
                    </div>
                  ))}
                </div>
              </>
            )}
          </div>
        </div>
      )}
    </div>
  )
}
