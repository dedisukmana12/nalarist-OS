import { useEffect, useMemo, useRef, useState } from 'react'
import { Link, useLocation } from 'react-router-dom'
import { LayoutGrid } from 'lucide-react'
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
    subtitle: 'Data master, akun RBAC, & CMS publik (pengaturan lembaga di ⚙️)',
    paths: ['/master', '/users', '/webprofile'],
  },
]

const RECENT_STORAGE_KEY = 'nos.recentModules'

function readRecentPaths(): string[] {
  try {
    const raw = localStorage.getItem(RECENT_STORAGE_KEY)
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
    const current = readRecentPaths().filter((p) => p !== path)
    localStorage.setItem(RECENT_STORAGE_KEY, JSON.stringify([path, ...current].slice(0, 6)))
  } catch {
    /* ignore storage errors */
  }
}

export default function WaffleLauncher({ items }: { items: AvailableNavigationItem[] }) {
  const [open, setOpen] = useState(false)
  const location = useLocation()
  const containerRef = useRef<HTMLDivElement>(null)

  useEffect(() => {
    recordRecentPath(location.pathname)
    setOpen(false)
  }, [location.pathname])

  useEffect(() => {
    if (!open) return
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
      window.removeEventListener('keydown', onKeyDown)
      window.removeEventListener('mousedown', onPointerDown)
    }
  }, [open])

  const itemByPath = useMemo(() => {
    const map = new Map<string, AvailableNavigationItem>()
    for (const item of items) map.set(item.path, item)
    return map
  }, [items])

  const recentItems = useMemo(() => {
    return readRecentPaths()
      .map((p) => itemByPath.get(p))
      .filter((x): x is AvailableNavigationItem => Boolean(x))
      .slice(0, 3)
  }, [itemByPath, open])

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
          className="absolute right-0 top-11 z-50 w-[min(92vw,370px)] overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] shadow-xl"
        >
          <div className="max-h-[76vh] overflow-y-auto p-3.5 space-y-4">
            {recentItems.length > 0 && (
              <div>
                <div className="mb-1.5 px-1 text-[10px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">
                  Terakhir Dibuka
                </div>
                <div className="grid grid-cols-3 gap-1.5">
                  {recentItems.map((item) => {
                    const Icon = item.icon
                    const active = location.pathname === item.path
                    return (
                      <Link
                        key={`rec-${item.path}`}
                        to={item.path}
                        className={cn(
                          'flex flex-col items-center gap-1.5 rounded-xl p-2 text-center transition',
                          active
                            ? 'bg-teal-500/12 text-teal-700 ring-1 ring-teal-500/30 dark:text-teal-300'
                            : 'hover:bg-black/[0.04] dark:hover:bg-white/[0.05]',
                        )}
                      >
                        <span className="flex h-8 w-8 items-center justify-center rounded-xl bg-teal-500/10 text-teal-700 dark:text-teal-300">
                          <Icon size={16} />
                        </span>
                        <span className="line-clamp-2 text-[11px] font-semibold leading-tight text-[var(--text)]">
                          {item.label}
                        </span>
                      </Link>
                    )
                  })}
                </div>
              </div>
            )}

            <div className={cn('space-y-4', recentItems.length > 0 && 'border-t border-[var(--border)] pt-3')}>
              {groups.map((group) => (
                <div key={group.key}>
                  <div className="mb-1.5 px-1">
                    <div className="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">{group.title}</div>
                    {group.subtitle && <div className="text-[10px] text-[var(--muted)]/80">{group.subtitle}</div>}
                  </div>
                  <div className="grid grid-cols-3 gap-1.5">
                    {group.items.map((item) => {
                      const Icon = item.icon
                      const active = location.pathname === item.path
                      return (
                        <Link
                          key={item.path}
                          to={item.path}
                          title={item.description}
                          className={cn(
                            'flex flex-col items-center gap-1.5 rounded-xl p-2 text-center transition',
                            active
                              ? 'bg-teal-500/12 text-teal-700 ring-1 ring-teal-500/30 dark:text-teal-300'
                              : 'hover:bg-black/[0.04] dark:hover:bg-white/[0.05]',
                          )}
                        >
                          <span className="flex h-8 w-8 items-center justify-center rounded-lg bg-black/[0.04] text-[var(--text)] dark:bg-white/[0.06]">
                            <Icon size={16} />
                          </span>
                          <span className="line-clamp-2 text-[11px] font-medium leading-tight text-[var(--text)]">
                            {item.label}
                          </span>
                        </Link>
                      )
                    })}
                  </div>
                </div>
              ))}
            </div>
          </div>
        </div>
      )}
    </div>
  )
}
