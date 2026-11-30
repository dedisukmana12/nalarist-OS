import { useEffect, useMemo, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { ArrowRight, CornerDownLeft, Search, X } from 'lucide-react'
import type { AvailableNavigationItem } from './navigation'
import { cn } from '../lib/utils'

export default function CommandPalette({ open, onClose, items }: {
  open: boolean
  onClose: () => void
  items: AvailableNavigationItem[]
}) {
  const navigate = useNavigate()
  const inputRef = useRef<HTMLInputElement>(null)
  const [query, setQuery] = useState('')
  const [selected, setSelected] = useState(0)

  const results = useMemo(() => {
    const term = query.trim().toLocaleLowerCase('id-ID')
    if (!term) return items
    return items.filter((item) => [item.label, item.description, item.groupLabel, ...item.keywords]
      .join(' ')
      .toLocaleLowerCase('id-ID')
      .includes(term))
  }, [items, query])

  useEffect(() => {
    if (!open) return
    setQuery('')
    setSelected(0)
    const timer = window.setTimeout(() => inputRef.current?.focus(), 20)
    return () => window.clearTimeout(timer)
  }, [open])

  useEffect(() => setSelected(0), [query])

  if (!open) return null

  const choose = (item: AvailableNavigationItem) => {
    navigate(item.path)
    onClose()
  }

  return (
    <div className="fixed inset-0 z-[70] flex items-start justify-center bg-black/50 px-4 pt-[12vh]" onMouseDown={onClose}>
      <div
        role="dialog"
        aria-modal="true"
        aria-label="Quick search dan app launcher"
        className="w-full max-w-2xl overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] shadow-2xl"
        onMouseDown={(event) => event.stopPropagation()}
        onKeyDown={(event) => {
          if (event.key === 'Escape') onClose()
          if (event.key === 'ArrowDown') {
            event.preventDefault()
            setSelected((current) => results.length ? (current + 1) % results.length : 0)
          }
          if (event.key === 'ArrowUp') {
            event.preventDefault()
            setSelected((current) => results.length ? (current - 1 + results.length) % results.length : 0)
          }
          if (event.key === 'Enter' && results[selected]) {
            event.preventDefault()
            choose(results[selected])
          }
        }}
      >
        <div className="flex items-center gap-3 border-b border-[var(--border)] px-4">
          <Search size={18} className="shrink-0 text-[var(--muted)]" />
          <input
            ref={inputRef}
            value={query}
            onChange={(event) => setQuery(event.target.value)}
            placeholder="Cari modul, menu, atau fitur…"
            aria-label="Cari aplikasi"
            className="h-14 min-w-0 flex-1 bg-transparent text-sm outline-none"
          />
          <kbd className="hidden rounded border border-[var(--border)] px-1.5 py-0.5 text-[10px] text-[var(--muted)] sm:inline">ESC</kbd>
          <button type="button" onClick={onClose} aria-label="Tutup quick search" className="cursor-pointer text-[var(--muted)] hover:text-[var(--text)]"><X size={18} /></button>
        </div>
        <div className="max-h-[52vh] overflow-y-auto p-2">
          {results.length === 0 ? (
            <div className="px-4 py-10 text-center">
              <div className="text-sm font-bold">Tidak ada hasil</div>
              <p className="mt-1 text-xs text-[var(--muted)]">Coba kata kunci seperti “rapor”, “presensi”, atau “pengaturan”.</p>
            </div>
          ) : results.map((item, index) => {
            const Icon = item.icon
            return (
              <button
                key={`${item.groupKey}-${item.path}`}
                type="button"
                onMouseEnter={() => setSelected(index)}
                onClick={() => choose(item)}
                className={cn(
                  'flex w-full items-center gap-3 rounded-xl px-3 py-2.5 text-left transition',
                  selected === index ? 'bg-teal-nos text-white' : 'hover:bg-black/5 dark:hover:bg-white/10',
                )}
              >
                <span className={cn('flex h-9 w-9 shrink-0 items-center justify-center rounded-lg', selected === index ? 'bg-white/15' : 'bg-teal-500/10 text-teal-700 dark:text-teal-300')}>
                  <Icon size={17} />
                </span>
                <span className="min-w-0 flex-1">
                  <span className="block truncate text-sm font-bold">{item.label}</span>
                  <span className={cn('block truncate text-[11px]', selected === index ? 'text-white/75' : 'text-[var(--muted)]')}>{item.groupLabel} • {item.description}</span>
                </span>
                {selected === index ? <CornerDownLeft size={15} className="shrink-0 opacity-75" /> : <ArrowRight size={14} className="shrink-0 opacity-30" />}
              </button>
            )
          })}
        </div>
        <div className="flex items-center justify-between border-t border-[var(--border)] px-4 py-2 text-[10px] text-[var(--muted)]">
          <span>↑↓ navigasi • Enter buka • Esc tutup</span>
          <span>{results.length} aplikasi</span>
        </div>
      </div>
    </div>
  )
}
