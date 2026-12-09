import { useEffect, useRef, useState, type PointerEvent as ReactPointerEvent, type ReactNode } from 'react'
import { ChevronDown, ChevronUp, PanelLeftClose, PanelLeftOpen, PanelRightClose, PanelRightOpen, X } from 'lucide-react'
import { cn } from '../../lib/utils'
import { useFocusTrap } from '../../hooks/useFocusTrap'

const DEFAULT_LEFT_WIDTH = 260
const DEFAULT_RIGHT_WIDTH = 280
const MIN_LEFT_WIDTH = 190
const MAX_LEFT_WIDTH = 460
const MIN_RIGHT_WIDTH = 200
const MAX_RIGHT_WIDTH = 480
const MIN_CENTER_WIDTH = 360
const COLLAPSE_THRESHOLD = 130
const COLLAPSED_WIDTH = 48

function readStoredWidth(key: string, fallback: number, min: number, max: number): number {
  if (typeof window === 'undefined') return fallback
  try {
    const raw = Number(localStorage.getItem(key))
    if (Number.isFinite(raw) && raw >= min && raw <= max) return Math.round(raw)
  } catch { /* ignore */ }
  return fallback
}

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
  const containerRef = useRef<HTMLDivElement>(null)
  const leftDrawerRef = useRef<HTMLDivElement>(null)
  const rightDrawerRef = useRef<HTMLDivElement>(null)
  const [leftOpen, setLeftOpen] = useState(() => {
    if (typeof window !== 'undefined' && window.innerWidth >= 1024 && window.innerWidth < 1180) return false
    return defaultLeftOpen
  })
  const [rightOpen, setRightOpen] = useState(() => {
    if (typeof window !== 'undefined' && window.innerWidth >= 1024 && window.innerWidth < 1280) return false
    return defaultRightOpen
  })
  const [leftWidth, setLeftWidth] = useState(() => readStoredWidth('nos.tripanel.leftWidth', DEFAULT_LEFT_WIDTH, MIN_LEFT_WIDTH, MAX_LEFT_WIDTH))
  const [rightWidth, setRightWidth] = useState(() => readStoredWidth('nos.tripanel.rightWidth', DEFAULT_RIGHT_WIDTH, MIN_RIGHT_WIDTH, MAX_RIGHT_WIDTH))
  const [draggingSide, setDraggingSide] = useState<'left' | 'right' | null>(null)
  const [mobileLeftOpen, setMobileLeftOpen] = useState(false)
  const [mobileRightOpen, setMobileRightOpen] = useState(false)
  const [summaryCollapsed, setSummaryCollapsed] = useState(false)

  useFocusTrap(leftDrawerRef, mobileLeftOpen)
  useFocusTrap(rightDrawerRef, mobileRightOpen)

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

  const startResize = (side: 'left' | 'right', event: ReactPointerEvent<HTMLDivElement>) => {
    event.preventDefault()
    const startX = event.clientX
    const startLeft = leftOpen ? leftWidth : COLLAPSED_WIDTH
    const startRight = rightOpen ? rightWidth : COLLAPSED_WIDTH
    const containerWidth = containerRef.current?.getBoundingClientRect().width ?? window.innerWidth

    setDraggingSide(side)
    const prevCursor = document.body.style.cursor
    const prevSelect = document.body.style.userSelect
    document.body.style.cursor = 'col-resize'
    document.body.style.userSelect = 'none'

    let latestWidth = side === 'left' ? startLeft : startRight
    let latestOpen = side === 'left' ? leftOpen : rightOpen

    const onMove = (e: PointerEvent) => {
      const dx = e.clientX - startX
      if (side === 'left') {
        const raw = startLeft + dx
        if (raw < COLLAPSE_THRESHOLD) {
          latestOpen = false
          setLeftOpen(false)
          return
        }
        const otherWidth = rightContent ? (rightOpen ? rightWidth : COLLAPSED_WIDTH) : 0
        const maxAllowed = Math.min(MAX_LEFT_WIDTH, Math.max(MIN_LEFT_WIDTH, containerWidth - otherWidth - MIN_CENTER_WIDTH))
        const clamped = Math.round(Math.max(MIN_LEFT_WIDTH, Math.min(maxAllowed, raw)))
        latestOpen = true
        latestWidth = clamped
        setLeftOpen(true)
        setLeftWidth(clamped)
      } else {
        const raw = startRight - dx
        if (raw < COLLAPSE_THRESHOLD) {
          latestOpen = false
          setRightOpen(false)
          return
        }
        const otherWidth = leftContent ? (leftOpen ? leftWidth : COLLAPSED_WIDTH) : 0
        const maxAllowed = Math.min(MAX_RIGHT_WIDTH, Math.max(MIN_RIGHT_WIDTH, containerWidth - otherWidth - MIN_CENTER_WIDTH))
        const clamped = Math.round(Math.max(MIN_RIGHT_WIDTH, Math.min(maxAllowed, raw)))
        latestOpen = true
        latestWidth = clamped
        setRightOpen(true)
        setRightWidth(clamped)
      }
    }

    const onUp = () => {
      setDraggingSide(null)
      document.body.style.cursor = prevCursor
      document.body.style.userSelect = prevSelect
      window.removeEventListener('pointermove', onMove)
      window.removeEventListener('pointerup', onUp)
      window.removeEventListener('pointercancel', onUp)
      if (latestOpen) {
        try {
          localStorage.setItem(side === 'left' ? 'nos.tripanel.leftWidth' : 'nos.tripanel.rightWidth', String(latestWidth))
        } catch { /* ignore */ }
      }
    }

    window.addEventListener('pointermove', onMove)
    window.addEventListener('pointerup', onUp)
    window.addEventListener('pointercancel', onUp)
  }

  const resetWidth = (side: 'left' | 'right') => {
    if (side === 'left') {
      setLeftOpen(true)
      setLeftWidth(DEFAULT_LEFT_WIDTH)
      try { localStorage.setItem('nos.tripanel.leftWidth', String(DEFAULT_LEFT_WIDTH)) } catch { /* ignore */ }
    } else {
      setRightOpen(true)
      setRightWidth(DEFAULT_RIGHT_WIDTH)
      try { localStorage.setItem('nos.tripanel.rightWidth', String(DEFAULT_RIGHT_WIDTH)) } catch { /* ignore */ }
    }
  }

  return (
    <div
      ref={containerRef}
      className="relative flex min-h-[calc(100vh-76px)] w-full flex-col gap-2 lg:h-[calc(100vh-76px)] lg:flex-row lg:gap-0 lg:overflow-hidden"
    >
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

      {/* Left Panel (Resizable Rounded Card) */}
      {leftContent && (
        <>
          <aside
            style={{ width: leftOpen ? `${leftWidth}px` : `${COLLAPSED_WIDTH}px` }}
            className={cn(
              'hidden shrink-0 flex-col overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] lg:flex lg:h-full',
              draggingSide === null && 'transition-[width] duration-150',
              !leftOpen && 'items-center',
            )}
          >
            <div className={cn('flex h-11 shrink-0 items-center border-b border-[var(--border)] px-3', leftOpen ? 'justify-between' : 'justify-center px-0')}>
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
              <div className="nos-scroll flex-1 overflow-y-auto p-3">{leftContent}</div>
            ) : (
              <div className="nos-scroll flex flex-1 flex-col items-center gap-2 overflow-y-auto py-3">{leftCollapsedIcons}</div>
            )}
          </aside>

          {/* Left Drag Resize Handle */}
          <div
            role="separator"
            aria-orientation="vertical"
            aria-label="Atur lebar panel kiri"
            title="Seret untuk mengatur lebar panel kiri (klik ganda untuk reset)"
            onPointerDown={(e) => startResize('left', e)}
            onDoubleClick={() => resetWidth('left')}
            className="group relative hidden w-2 shrink-0 cursor-col-resize select-none items-center justify-center lg:flex"
          >
            <div
              className={cn(
                'h-12 w-1 rounded-full transition-all duration-150',
                draggingSide === 'left'
                  ? 'h-20 bg-teal-nos'
                  : 'bg-transparent group-hover:h-16 group-hover:bg-teal-nos/60',
              )}
            />
          </div>
        </>
      )}

      {/* Center Panel */}
      <section className="flex min-h-0 min-w-0 flex-1 flex-col overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] lg:h-full">
        {summaryCard && (
          <div className="border-b border-[var(--border)] bg-black/[0.015] px-4 py-2.5 dark:bg-white/[0.02]">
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

        <div className="nos-scroll flex-1 overflow-y-auto p-3.5 md:p-4">{children}</div>

        {promptBar && (
          <div className="border-t border-[var(--border)] bg-[var(--surface)] px-3.5 py-2.5">
            {promptBar}
          </div>
        )}
      </section>

      {/* Right Panel (Resizable Studio Rounded Card) */}
      {rightContent && (
        <>
          {/* Right Drag Resize Handle */}
          <div
            role="separator"
            aria-orientation="vertical"
            aria-label="Atur lebar panel kanan"
            title="Seret untuk mengatur lebar panel kanan (klik ganda untuk reset)"
            onPointerDown={(e) => startResize('right', e)}
            onDoubleClick={() => resetWidth('right')}
            className="group relative hidden w-2 shrink-0 cursor-col-resize select-none items-center justify-center lg:flex"
          >
            <div
              className={cn(
                'h-12 w-1 rounded-full transition-all duration-150',
                draggingSide === 'right'
                  ? 'h-20 bg-teal-nos'
                  : 'bg-transparent group-hover:h-16 group-hover:bg-teal-nos/60',
              )}
            />
          </div>

          <aside
            style={{ width: rightOpen ? `${rightWidth}px` : `${COLLAPSED_WIDTH}px` }}
            className={cn(
              'hidden shrink-0 flex-col overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] lg:flex lg:h-full',
              draggingSide === null && 'transition-[width] duration-150',
              !rightOpen && 'items-center',
            )}
          >
            <div className={cn('flex h-11 shrink-0 items-center border-b border-[var(--border)] px-3', rightOpen ? 'justify-between' : 'justify-center px-0')}>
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
              <div className="nos-scroll flex-1 overflow-y-auto p-3">{rightContent}</div>
            ) : (
              <div className="nos-scroll flex flex-1 flex-col items-center gap-2 overflow-y-auto py-3">{rightCollapsedIcons}</div>
            )}
          </aside>
        </>
      )}

      {/* Mobile Left Drawer */}
      {leftContent && mobileLeftOpen && (
        <div className="fixed inset-0 z-50 flex lg:hidden">
          <div className="fixed inset-0 bg-black/40" onClick={() => setMobileLeftOpen(false)} />
          <div
            role="dialog"
            aria-modal="true"
            aria-label={`Panel ${leftTitle}`}
            ref={leftDrawerRef}
            className="relative z-10 flex w-[min(85vw,320px)] flex-col bg-[var(--surface)] shadow-xl"
          >
            <div className="flex h-12 items-center justify-between border-b border-[var(--border)] px-4">
              <span className="text-xs font-bold text-[var(--text)]">{leftTitle}</span>
              <button type="button" onClick={() => setMobileLeftOpen(false)} aria-label={`Tutup panel ${leftTitle}`} className="cursor-pointer inline-flex h-11 w-11 items-center justify-center text-[var(--muted)]"><X size={18} /></button>
            </div>
            <div className="flex-1 overflow-y-auto p-3.5">{leftContent}</div>
          </div>
        </div>
      )}

      {/* Mobile Right Sheet */}
      {rightContent && mobileRightOpen && (
        <div className="fixed inset-0 z-50 flex justify-end lg:hidden">
          <div className="fixed inset-0 bg-black/40" onClick={() => setMobileRightOpen(false)} />
          <div
            role="dialog"
            aria-modal="true"
            aria-label={`Panel ${rightTitle}`}
            ref={rightDrawerRef}
            className="relative z-10 flex w-[min(92vw,360px)] flex-col bg-[var(--surface)] shadow-xl"
          >
            <div className="flex h-12 items-center justify-between border-b border-[var(--border)] px-4">
              <span className="text-xs font-bold text-[var(--text)]">{rightTitle}</span>
              <button type="button" onClick={() => setMobileRightOpen(false)} aria-label={`Tutup panel ${rightTitle}`} className="cursor-pointer inline-flex h-11 w-11 items-center justify-center text-[var(--muted)]"><X size={18} /></button>
            </div>
            <div className="flex-1 overflow-y-auto p-3.5">{rightContent}</div>
          </div>
        </div>
      )}
    </div>
  )
}
