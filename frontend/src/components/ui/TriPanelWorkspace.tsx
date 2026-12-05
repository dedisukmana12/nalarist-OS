import { useEffect, useState, type ReactNode } from 'react'
import { ChevronDown, ChevronUp, PanelLeftClose, PanelLeftOpen, PanelRightClose, PanelRightOpen, X } from 'lucide-react'
import { cn } from '../../lib/utils'

export interface TriPanelWorkspaceProps {
  leftTitle?: string
  leftContent?: ReactNode
  leftCollapsedIcons?: ReactNode
  summaryCard?: ReactNode
  summaryTitle?: string
  summaryActions?: ReactNode
  children: ReactNode
  promptBar?: ReactNode
  rightTitle?: string
  rightContent?: ReactNode
  rightCollapsedIcons?: ReactNode
  defaultLeftOpen?: boolean
  defaultRightOpen?: boolean
}

export function TriPanelWorkspace({
  leftTitle = 'Konteks Hari Ini',
  leftContent,
  leftCollapsedIcons,
  summaryCard,
  summaryTitle = 'Sapaan & Ringkasan',
  summaryActions,
  children,
  promptBar,
  rightTitle = 'Studio Cepat',
  rightContent,
  rightCollapsedIcons,
  defaultLeftOpen = true,
  defaultRightOpen = true,
}: TriPanelWorkspaceProps) {
  const [leftOpen, setLeftOpen] = useState(() => {
    if (typeof window !== 'undefined' && window.innerWidth >= 1024 && window.innerWidth < 1180) return false
    return defaultLeftOpen
  })
  const [rightOpen, setRightOpen] = useState(() => {
    if (typeof window !== 'undefined' && window.innerWidth >= 1024 && window.innerWidth < 1280) return false
    return defaultRightOpen
  })
  const [mobileLeftOpen, setMobileLeftOpen] = useState(false)
  const [mobileRightOpen, setMobileRightOpen] = useState(false)
  const [summaryCollapsed, setSummaryCollapsed] = useState(false)

  useEffect(() => {
    if (!mobileLeftOpen && !mobileRightOpen) return
    const prevOverflow = document.body.style.overflow
    document.body.style.overflow = 'hidden'
    const onKeyDown = (e: KeyboardEvent) => {
      if (e.key === 'Escape') {
        setMobileLeftOpen(false)
        setMobileRightOpen(false)
      }
    }
    window.addEventListener('keydown', onKeyDown)
    return () => {
      document.body.style.overflow = prevOverflow
      window.removeEventListener('keydown', onKeyDown)
    }
  }, [mobileLeftOpen, mobileRightOpen])

  return (
    <div className="relative flex min-h-[calc(100vh-88px)] w-full flex-col gap-3 lg:h-[calc(100vh-88px)] lg:flex-row lg:overflow-hidden">
      {/* Mobile Panel Toggles */}
      {(leftContent || rightContent) && (
        <div className="flex items-center justify-between gap-2 lg:hidden">
          {leftContent ? (
            <button
              type="button"
              onClick={() => setMobileLeftOpen(true)}
              className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-xs font-semibold text-[var(--text)]"
            >
              <PanelLeftOpen size={15} />
              <span>{leftTitle}</span>
            </button>
          ) : <span />}
          {rightContent && (
            <button
              type="button"
              onClick={() => setMobileRightOpen(true)}
              className="inline-flex cursor-pointer items-center gap-1.5 rounded-xl border border-[var(--border)] bg-[var(--surface)] px-3 py-2 text-xs font-semibold text-[var(--text)]"
            >
              <PanelRightOpen size={15} />
              <span>{rightTitle}</span>
            </button>
          )}
        </div>
      )}

      {/* Left Panel (NotebookLM Rounded Card) */}
      {leftContent && (
        <aside
          className={cn(
            'hidden shrink-0 flex-col overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] transition-all duration-200 lg:flex lg:h-full',
            leftOpen ? 'w-[280px]' : 'w-12 items-center',
          )}
        >
          <div className={cn('flex h-12 shrink-0 items-center border-b border-[var(--border)] px-3.5', leftOpen ? 'justify-between' : 'justify-center px-0')}>
            {leftOpen && <span className="truncate text-xs font-bold text-[var(--text)]">{leftTitle}</span>}
            <button
              type="button"
              onClick={() => setLeftOpen((v) => !v)}
              aria-label={leftOpen ? 'Ciutkan panel kiri' : 'Buka panel kiri'}
              title={leftOpen ? 'Ciutkan panel' : 'Buka panel'}
              className="cursor-pointer rounded-lg p-1.5 text-[var(--muted)] hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10"
            >
              {leftOpen ? <PanelLeftClose size={16} /> : <PanelLeftOpen size={16} />}
            </button>
          </div>
          {leftOpen ? (
            <div className="nos-scroll flex-1 overflow-y-auto p-3.5">{leftContent}</div>
          ) : (
            <div className="nos-scroll flex flex-1 flex-col items-center gap-2 overflow-y-auto py-3">{leftCollapsedIcons}</div>
          )}
        </aside>
      )}

      {/* Center Panel (NotebookLM Rounded Card) */}
      <section className="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] lg:h-full">
        {summaryCard && (
          <div className="border-b border-[var(--border)] bg-black/[0.015] px-4 py-3 dark:bg-white/[0.02]">
            <div className="flex items-center justify-between gap-2">
              <span className="text-xs font-bold text-teal-700 dark:text-teal-300">{summaryTitle}</span>
              <div className="flex items-center gap-1">
                {summaryActions}
                <button
                  type="button"
                  onClick={() => setSummaryCollapsed((v) => !v)}
                  aria-label={summaryCollapsed ? 'Tampilkan ringkasan' : 'Lipat ringkasan'}
                  className="inline-flex cursor-pointer items-center gap-1 rounded-full px-2 py-1 text-[11px] font-semibold text-[var(--muted)] hover:bg-black/5 dark:hover:bg-white/10"
                >
                  {summaryCollapsed ? <ChevronDown size={14} /> : <ChevronUp size={14} />}
                  <span>{summaryCollapsed ? 'Buka' : 'Lipat'}</span>
                </button>
              </div>
            </div>
            {!summaryCollapsed && (
              <div className="nos-scroll mt-2 max-h-[24vh] overflow-y-auto">{summaryCard}</div>
            )}
          </div>
        )}

        <div className="nos-scroll flex-1 overflow-y-auto p-4 md:p-5">{children}</div>

        {promptBar && (
          <div className="border-t border-[var(--border)] bg-[var(--surface)] px-4 py-3">
            {promptBar}
          </div>
        )}
      </section>

      {/* Right Panel (NotebookLM Studio Rounded Card) */}
      {rightContent && (
        <aside
          className={cn(
            'hidden shrink-0 flex-col overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] transition-all duration-200 lg:flex lg:h-full',
            rightOpen ? 'w-[300px]' : 'w-12 items-center',
          )}
        >
          <div className={cn('flex h-12 shrink-0 items-center border-b border-[var(--border)] px-3.5', rightOpen ? 'justify-between' : 'justify-center px-0')}>
            {rightOpen && <span className="truncate text-xs font-bold text-[var(--text)]">{rightTitle}</span>}
            <button
              type="button"
              onClick={() => setRightOpen((v) => !v)}
              aria-label={rightOpen ? 'Ciutkan studio kanan' : 'Buka studio kanan'}
              title={rightOpen ? 'Ciutkan studio' : 'Buka studio'}
              className="cursor-pointer rounded-lg p-1.5 text-[var(--muted)] hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10"
            >
              {rightOpen ? <PanelRightClose size={16} /> : <PanelRightOpen size={16} />}
            </button>
          </div>
          {rightOpen ? (
            <div className="nos-scroll flex-1 overflow-y-auto p-3.5">{rightContent}</div>
          ) : (
            <div className="nos-scroll flex flex-1 flex-col items-center gap-2 overflow-y-auto py-3">{rightCollapsedIcons}</div>
          )}
        </aside>
      )}

      {/* Mobile Left Drawer */}
      {leftContent && mobileLeftOpen && (
        <div className="fixed inset-0 z-50 flex lg:hidden">
          <div className="fixed inset-0 bg-black/40" onClick={() => setMobileLeftOpen(false)} />
          <div className="relative z-10 flex w-[min(85vw,320px)] flex-col bg-[var(--surface)] shadow-xl">
            <div className="flex h-12 items-center justify-between border-b border-[var(--border)] px-4">
              <span className="text-xs font-bold text-[var(--text)]">{leftTitle}</span>
              <button type="button" onClick={() => setMobileLeftOpen(false)} className="cursor-pointer p-1 text-[var(--muted)]"><X size={18} /></button>
            </div>
            <div className="flex-1 overflow-y-auto p-3.5">{leftContent}</div>
          </div>
        </div>
      )}

      {/* Mobile Right Sheet */}
      {rightContent && mobileRightOpen && (
        <div className="fixed inset-0 z-50 flex justify-end lg:hidden">
          <div className="fixed inset-0 bg-black/40" onClick={() => setMobileRightOpen(false)} />
          <div className="relative z-10 flex w-[min(92vw,360px)] flex-col bg-[var(--surface)] shadow-xl">
            <div className="flex h-12 items-center justify-between border-b border-[var(--border)] px-4">
              <span className="text-xs font-bold text-[var(--text)]">{rightTitle}</span>
              <button type="button" onClick={() => setMobileRightOpen(false)} className="cursor-pointer p-1 text-[var(--muted)]"><X size={18} /></button>
            </div>
            <div className="flex-1 overflow-y-auto p-3.5">{rightContent}</div>
          </div>
        </div>
      )}
    </div>
  )
}
