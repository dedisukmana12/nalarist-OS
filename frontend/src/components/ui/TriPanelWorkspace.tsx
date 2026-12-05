import { useState, type ReactNode } from 'react'
import { ChevronDown, ChevronUp, PanelLeftClose, PanelLeftOpen, PanelRightClose, PanelRightOpen, X } from 'lucide-react'
import { cn } from '../../lib/utils'

export interface TriPanelWorkspaceProps {
  leftTitle?: string
  leftContent?: ReactNode
  leftCollapsedIcons?: ReactNode
  summaryCard?: ReactNode
  summaryTitle?: string
  children: ReactNode
  promptBar?: ReactNode
  rightTitle?: string
  rightContent?: ReactNode
  rightCollapsedIcons?: ReactNode
  defaultLeftOpen?: boolean
  defaultRightOpen?: boolean
}

export function TriPanelWorkspace({
  leftTitle = 'Konteks & Navigasi',
  leftContent,
  leftCollapsedIcons,
  summaryCard,
  summaryTitle = 'Ringkasan Tugas',
  children,
  promptBar,
  rightTitle = 'Studio Dokumen',
  rightContent,
  rightCollapsedIcons,
  defaultLeftOpen = true,
  defaultRightOpen = true,
}: TriPanelWorkspaceProps) {
  const [leftOpen, setLeftOpen] = useState(defaultLeftOpen)
  const [rightOpen, setRightOpen] = useState(defaultRightOpen)
  const [mobileLeftOpen, setMobileLeftOpen] = useState(false)
  const [mobileRightOpen, setMobileRightOpen] = useState(false)
  const [summaryCollapsed, setSummaryCollapsed] = useState(false)

  return (
    <div className="relative flex min-h-[calc(100vh-56px)] w-full flex-col lg:flex-row">
      {/* Mobile Panel Toggles */}
      {(leftContent || rightContent) && (
        <div className="flex items-center justify-between gap-2 border-b border-[var(--border)] bg-[var(--surface)] px-3 py-2 lg:hidden">
          {leftContent ? (
            <button
              type="button"
              onClick={() => setMobileLeftOpen(true)}
              className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold text-[var(--text)]"
            >
              <PanelLeftOpen size={15} />
              <span>{leftTitle}</span>
            </button>
          ) : <span />}
          {rightContent && (
            <button
              type="button"
              onClick={() => setMobileRightOpen(true)}
              className="inline-flex cursor-pointer items-center gap-1.5 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold text-[var(--text)]"
            >
              <PanelRightOpen size={15} />
              <span>{rightTitle}</span>
            </button>
          )}
        </div>
      )}

      {/* Left Panel (Desktop) */}
      {leftContent && (
        <aside
          className={cn(
            'hidden shrink-0 flex-col border-r border-[var(--border)] bg-[var(--surface)] transition-all duration-200 lg:flex',
            leftOpen ? 'w-[300px]' : 'w-12 items-center',
          )}
        >
          <div className={cn('flex h-11 items-center border-b border-[var(--border)] px-3', leftOpen ? 'justify-between' : 'justify-center px-0')}>
            {leftOpen && <span className="truncate text-xs font-bold uppercase tracking-wider text-[var(--muted)]">{leftTitle}</span>}
            <button
              type="button"
              onClick={() => setLeftOpen((v) => !v)}
              aria-label={leftOpen ? 'Ciutkan panel kiri' : 'Buka panel kiri'}
              className="cursor-pointer rounded-lg p-1.5 text-[var(--muted)] hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10"
            >
              {leftOpen ? <PanelLeftClose size={16} /> : <PanelLeftOpen size={16} />}
            </button>
          </div>
          {leftOpen ? (
            <div className="flex-1 overflow-y-auto p-3">{leftContent}</div>
          ) : (
            <div className="flex flex-col items-center gap-2 py-3">{leftCollapsedIcons}</div>
          )}
        </aside>
      )}

      {/* Center Panel */}
      <section className="flex min-w-0 flex-1 flex-col">
        {summaryCard && (
          <div className="border-b border-[var(--border)] bg-[var(--surface)]/70 px-4 py-2.5">
            <div className="flex items-center justify-between gap-2">
              <span className="text-xs font-bold uppercase tracking-wider text-teal-700 dark:text-teal-300">{summaryTitle}</span>
              <button
                type="button"
                onClick={() => setSummaryCollapsed((v) => !v)}
                aria-label={summaryCollapsed ? 'Tampilkan ringkasan' : 'Lipat ringkasan'}
                className="inline-flex cursor-pointer items-center gap-1 rounded-md px-2 py-1 text-[11px] font-semibold text-[var(--muted)] hover:bg-black/5 dark:hover:bg-white/10"
              >
                {summaryCollapsed ? <ChevronDown size={14} /> : <ChevronUp size={14} />}
                <span>{summaryCollapsed ? 'Buka' : 'Lipat'}</span>
              </button>
            </div>
            {!summaryCollapsed && (
              <div className="mt-2 max-h-[25vh] overflow-y-auto">{summaryCard}</div>
            )}
          </div>
        )}

        <div className="flex-1 overflow-y-auto p-4 md:p-6">{children}</div>

        {promptBar && (
          <div className="sticky bottom-0 z-10 border-t border-[var(--border)] bg-[var(--surface)]/95 px-4 py-3 backdrop-blur">
            {promptBar}
          </div>
        )}
      </section>

      {/* Right Panel (Desktop) */}
      {rightContent && (
        <aside
          className={cn(
            'hidden shrink-0 flex-col border-l border-[var(--border)] bg-[var(--surface)] transition-all duration-200 lg:flex',
            rightOpen ? 'w-[360px]' : 'w-12 items-center',
          )}
        >
          <div className={cn('flex h-11 items-center border-b border-[var(--border)] px-3', rightOpen ? 'justify-between' : 'justify-center px-0')}>
            {rightOpen && <span className="truncate text-xs font-bold uppercase tracking-wider text-[var(--muted)]">{rightTitle}</span>}
            <button
              type="button"
              onClick={() => setRightOpen((v) => !v)}
              aria-label={rightOpen ? 'Ciutkan studio kanan' : 'Buka studio kanan'}
              className="cursor-pointer rounded-lg p-1.5 text-[var(--muted)] hover:bg-black/5 hover:text-[var(--text)] dark:hover:bg-white/10"
            >
              {rightOpen ? <PanelRightClose size={16} /> : <PanelRightOpen size={16} />}
            </button>
          </div>
          {rightOpen ? (
            <div className="flex-1 overflow-y-auto p-3">{rightContent}</div>
          ) : (
            <div className="flex flex-col items-center gap-2 py-3">{rightCollapsedIcons}</div>
          )}
        </aside>
      )}

      {/* Mobile Left Drawer */}
      {leftContent && mobileLeftOpen && (
        <div className="fixed inset-0 z-50 flex lg:hidden">
          <div className="fixed inset-0 bg-black/40" onClick={() => setMobileLeftOpen(false)} />
          <div className="relative z-10 flex w-[min(85vw,320px)] flex-col bg-[var(--surface)] shadow-xl">
            <div className="flex h-12 items-center justify-between border-b border-[var(--border)] px-4">
              <span className="text-xs font-bold uppercase tracking-wider text-[var(--muted)]">{leftTitle}</span>
              <button type="button" onClick={() => setMobileLeftOpen(false)} className="cursor-pointer p-1 text-[var(--muted)]"><X size={18} /></button>
            </div>
            <div className="flex-1 overflow-y-auto p-3">{leftContent}</div>
          </div>
        </div>
      )}

      {/* Mobile Right Sheet */}
      {rightContent && mobileRightOpen && (
        <div className="fixed inset-0 z-50 flex justify-end lg:hidden">
          <div className="fixed inset-0 bg-black/40" onClick={() => setMobileRightOpen(false)} />
          <div className="relative z-10 flex w-[min(92vw,380px)] flex-col bg-[var(--surface)] shadow-xl">
            <div className="flex h-12 items-center justify-between border-b border-[var(--border)] px-4">
              <span className="text-xs font-bold uppercase tracking-wider text-[var(--muted)]">{rightTitle}</span>
              <button type="button" onClick={() => setMobileRightOpen(false)} className="cursor-pointer p-1 text-[var(--muted)]"><X size={18} /></button>
            </div>
            <div className="flex-1 overflow-y-auto p-3">{rightContent}</div>
          </div>
        </div>
      )}
    </div>
  )
}
