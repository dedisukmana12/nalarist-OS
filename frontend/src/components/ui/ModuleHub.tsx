import type { ReactNode } from 'react'
import type { LucideIcon } from 'lucide-react'
import { ArrowLeft } from 'lucide-react'
import { useSearchParams } from 'react-router-dom'

export interface ModuleHubItem {
  id: string
  label: string
  description: string
  icon: LucideIcon
  content: ReactNode
  badge?: ReactNode
}

interface ModuleHubProps {
  title: string
  description?: string
  items: ModuleHubItem[]
  actions?: ReactNode
  defaultTab?: string
}

const iconColors = [
  'bg-sky-500/10 text-sky-700 ring-sky-500/10 dark:text-sky-300',
  'bg-emerald-500/10 text-emerald-700 ring-emerald-500/10 dark:text-emerald-300',
  'bg-violet-500/10 text-violet-700 ring-violet-500/10 dark:text-violet-300',
  'bg-amber-500/10 text-amber-700 ring-amber-500/10 dark:text-amber-300',
  'bg-rose-500/10 text-rose-700 ring-rose-500/10 dark:text-rose-300',
]

export default function ModuleHub({ title, description, items, actions, defaultTab }: ModuleHubProps) {
  const [searchParams, setSearchParams] = useSearchParams()
  const selectedId = searchParams.get('tab')
  const selected = items.find((item) => item.id === selectedId)
    ?? (defaultTab ? items.find((item) => item.id === defaultTab) : undefined)

  const selectItem = (id: string) => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.set('tab', id)
      return next
    })
  }

  const backToHub = () => {
    setSearchParams((current) => {
      const next = new URLSearchParams(current)
      next.delete('tab')
      return next
    }, { replace: true })
  }

  if (selected) {
    return (
      <section className="w-full space-y-4">
        <header className="space-y-3 border-b border-[var(--border)] pb-3">
          <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
            {!defaultTab && (
              <button
                type="button"
                onClick={backToHub}
                className="inline-flex w-fit cursor-pointer items-center gap-2 rounded-lg px-3 py-2 text-sm font-semibold text-[var(--muted)] transition hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10"
              >
                <ArrowLeft size={17} />
                Kembali ke {title}
              </button>
            )}
            <div className={defaultTab ? 'min-w-0 flex-1' : 'min-w-0 flex-1 sm:border-l sm:border-[var(--border)] sm:pl-4'}>
              {defaultTab && (
                <div className="text-[11px] font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">{title}</div>
              )}
              <h2 className="truncate text-xl font-extrabold text-[var(--text)]">{selected.label}</h2>
              <p className="mt-0.5 text-sm text-[var(--muted)]">{selected.description}</p>
            </div>
            {actions}
          </div>

          {items.length > 1 && (
            <div
              role="tablist"
              aria-label={`Tab ${title}`}
              className="nos-scroll flex items-center gap-1.5 overflow-x-auto pt-1"
            >
              {items.map((item) => {
                const Icon = item.icon
                const active = item.id === selected.id
                return (
                  <button
                    key={item.id}
                    type="button"
                    role="tab"
                    aria-selected={active}
                    onClick={() => selectItem(item.id)}
                    className={`inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border px-3 py-1.5 text-xs font-semibold transition ${
                      active
                        ? 'border-teal-600/40 bg-teal-500/12 text-teal-700 dark:border-teal-400/40 dark:text-teal-300'
                        : 'border-[var(--border)] bg-[var(--surface)] text-[var(--muted)] hover:bg-black/[0.04] hover:text-[var(--text)] dark:hover:bg-white/[0.05]'
                    }`}
                  >
                    <Icon size={14} />
                    <span>{item.label}</span>
                    {item.badge !== undefined && item.badge !== null && (
                      <span className="rounded-full bg-black/[0.07] px-1.5 py-0.5 text-[10px] font-bold text-[var(--text)] dark:bg-white/10">
                        {item.badge}
                      </span>
                    )}
                  </button>
                )
              })}
            </div>
          )}
        </header>
        {selected.content !== null && (
          <div className="w-full min-w-0">{selected.content}</div>
        )}
      </section>
    )
  }

  return (
    <section className="w-full">
      <header className="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
          <h1 className="text-2xl font-black tracking-tight text-[var(--text)]">{title}</h1>
          {description && <p className="mt-1 text-sm text-[var(--muted)]">{description}</p>}
        </div>
        {actions}
      </header>
      <div className="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
        {items.map((item, index) => {
          const Icon = item.icon
          const color = iconColors[index % iconColors.length]
          return (
            <button
              key={item.id}
              type="button"
              onClick={() => selectItem(item.id)}
              className="group relative flex min-h-40 cursor-pointer flex-col items-center rounded-2xl border border-[var(--border)] bg-[var(--surface)] px-3 py-4 text-center shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-teal-500/30 hover:shadow-lg focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-teal-500"
              aria-label={`Buka ${item.label}`}
            >
              {item.badge !== undefined && item.badge !== null && (
                <span className="absolute right-2 top-2 min-w-7 rounded-full border border-[var(--border)] bg-[var(--surface)] px-2 py-0.5 text-[11px] font-bold text-[var(--text)] shadow-sm">
                  {item.badge}
                </span>
              )}
              <span className={`mb-3 grid h-16 w-16 place-items-center rounded-2xl ring-1 transition group-hover:scale-105 ${color}`}>
                <Icon size={28} strokeWidth={1.8} />
              </span>
              <span className="text-sm font-bold leading-snug text-[var(--text)]">{item.label}</span>
              <span className="mt-1 line-clamp-2 text-[11px] leading-snug text-[var(--muted)]">{item.description}</span>
            </button>
          )
        })}
      </div>
    </section>
  )
}
