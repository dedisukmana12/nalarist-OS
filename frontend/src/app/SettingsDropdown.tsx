import { useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import {
  Keyboard, LifeBuoy, Moon, Rocket, Settings, SlidersHorizontal, Sun,
} from 'lucide-react'
import { cn } from '../lib/utils'

export default function SettingsDropdown({
  canSettings,
  dark,
  onToggleTheme,
  onOpenSettingsModal,
  onOpenSearch,
}: {
  canSettings: boolean
  dark: boolean
  onToggleTheme: () => void
  onOpenSettingsModal: () => void
  onOpenSearch: () => void
}) {
  const [open, setOpen] = useState(false)
  const containerRef = useRef<HTMLDivElement>(null)
  const navigate = useNavigate()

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

  return (
    <div ref={containerRef} className="relative">
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        aria-label="Menu Pengaturan"
        aria-expanded={open}
        title="Pengaturan"
        className={cn(
          'inline-flex h-9 w-9 cursor-pointer items-center justify-center rounded-full transition',
          open
            ? 'bg-teal-500/15 text-teal-700 dark:text-teal-300'
            : 'text-[var(--muted)] hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10',
        )}
      >
        <Settings size={18} />
      </button>

      {open && (
        <div
          role="menu"
          aria-label="Menu Pengaturan"
          className="absolute right-0 top-11 z-50 w-64 overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] py-1.5 shadow-xl"
        >
          {canSettings && (
            <>
              <button
                type="button"
                role="menuitem"
                onClick={() => {
                  setOpen(false)
                  onOpenSettingsModal()
                }}
                className="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-xs font-medium text-[var(--text)] transition hover:bg-black/[0.04] dark:hover:bg-white/[0.06]"
              >
                <SlidersHorizontal size={16} className="shrink-0 text-teal-700 dark:text-teal-300" />
                <span className="flex-1">Pengaturan Lembaga</span>
                <span className="text-[10px] text-[var(--muted)]">7 Tab</span>
              </button>
              <button
                type="button"
                role="menuitem"
                onClick={() => {
                  setOpen(false)
                  navigate('/pengaturan?tab=setup')
                }}
                className="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-xs font-medium text-[var(--text)] transition hover:bg-black/[0.04] dark:hover:bg-white/[0.06]"
              >
                <Rocket size={16} className="shrink-0 text-[var(--muted)]" />
                <span className="flex-1">Setup Wizard 5 Langkah</span>
              </button>
              <div className="my-1 border-t border-[var(--border)]" />
            </>
          )}

          {/* Inline Theme Toggle (NotebookLM style) */}
          <button
            type="button"
            role="menuitemcheckbox"
            aria-checked={dark}
            onClick={onToggleTheme}
            className="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-xs font-medium text-[var(--text)] transition hover:bg-black/[0.04] dark:hover:bg-white/[0.06]"
          >
            {dark ? <Sun size={16} className="shrink-0 text-[var(--muted)]" /> : <Moon size={16} className="shrink-0 text-[var(--muted)]" />}
            <span className="flex-1">Mode Gelap</span>
            <span
              className={cn(
                'inline-flex h-5 w-9 items-center rounded-full p-0.5 transition-colors',
                dark ? 'bg-teal-nos justify-end' : 'bg-black/15 dark:bg-white/20 justify-start',
              )}
            >
              <span className="h-4 w-4 rounded-full bg-white shadow-sm" />
            </span>
          </button>

          <button
            type="button"
            role="menuitem"
            onClick={() => {
              setOpen(false)
              onOpenSearch()
            }}
            className="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-xs font-medium text-[var(--text)] transition hover:bg-black/[0.04] dark:hover:bg-white/[0.06]"
          >
            <Keyboard size={16} className="shrink-0 text-[var(--muted)]" />
            <span className="flex-1">Pencarian Cepat</span>
            <kbd className="text-[10px] text-[var(--muted)]">Ctrl+K</kbd>
          </button>

          <div className="my-1 border-t border-[var(--border)]" />

          <button
            type="button"
            role="menuitem"
            onClick={() => {
              setOpen(false)
              navigate('/pengaturan?tab=support')
            }}
            className="flex w-full cursor-pointer items-center gap-3 px-4 py-2.5 text-left text-xs font-medium text-[var(--text)] transition hover:bg-black/[0.04] dark:hover:bg-white/[0.06]"
          >
            <LifeBuoy size={16} className="shrink-0 text-[var(--muted)]" />
            <span className="flex-1">Bantuan &amp; Support IT</span>
          </button>
        </div>
      )}
    </div>
  )
}
