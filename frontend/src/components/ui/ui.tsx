import * as React from 'react'
import { X } from 'lucide-react'
import { cn } from '../../lib/utils'

type BtnVariant = 'primary' | 'outline' | 'danger' | 'ghost' | 'success'
const btnStyles: Record<BtnVariant, string> = {
  primary: 'bg-teal-nos text-white hover:bg-emerald-nos',
  outline: 'border border-[var(--border)] hover:bg-black/5 dark:hover:bg-white/5',
  danger: 'bg-red-600 text-white hover:bg-red-700',
  success: 'bg-emerald-600 text-white hover:bg-emerald-700',
  ghost: 'hover:bg-black/5 dark:hover:bg-white/5',
}
export function Button({ variant = 'primary', size = 'md', className, ...p }:
  React.ButtonHTMLAttributes<HTMLButtonElement> & { variant?: BtnVariant; size?: 'sm' | 'md' }) {
  return (
    <button
      {...p}
      className={cn(
        'inline-flex items-center justify-center gap-1.5 rounded-lg font-semibold transition disabled:opacity-50 disabled:pointer-events-none cursor-pointer',
        size === 'sm' ? 'px-2.5 py-1 text-xs' : 'px-4 py-2 text-sm',
        btnStyles[variant], className,
      )}
    />
  )
}

export function Card({ className, ...p }: React.HTMLAttributes<HTMLDivElement>) {
  return (
    <div
      {...p}
      className={cn(
        'overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)] shadow-[0_1px_3px_rgba(15,23,42,0.05),0_1px_2px_rgba(15,23,42,0.03)]',
        className,
      )}
    />
  )
}
export function CardHeader({ className, ...p }: React.HTMLAttributes<HTMLDivElement>) {
  return (
    <div
      {...p}
      className={cn(
        'px-5 py-3.5 border-b border-[var(--border)] bg-black/[0.012] dark:bg-white/[0.015] font-bold text-sm',
        className,
      )}
    />
  )
}

const badgeStyles = {
  danger: 'bg-red-100 text-red-700 dark:bg-red-950/80 dark:text-red-300',
  warning: 'bg-amber-100 text-amber-700 dark:bg-amber-950/80 dark:text-amber-300',
  info: 'bg-sky-100 text-sky-700 dark:bg-sky-950/80 dark:text-sky-300',
  success: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/80 dark:text-emerald-300',
  neutral: 'bg-slate-100 text-slate-700 dark:bg-slate-800 dark:text-slate-300',
}
export function Badge({ tone = 'neutral', className, ...p }:
  React.HTMLAttributes<HTMLSpanElement> & { tone?: keyof typeof badgeStyles }) {
  return <span {...p} className={cn('inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold tracking-wide', badgeStyles[tone], className)} />
}

export const Input = React.forwardRef<HTMLInputElement, React.InputHTMLAttributes<HTMLInputElement>>(
  ({ className, ...p }, ref) => (
    <input ref={ref} {...p} className={cn('w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos', className)} />
  ))
Input.displayName = 'Input'

export const Textarea = React.forwardRef<HTMLTextAreaElement, React.TextareaHTMLAttributes<HTMLTextAreaElement>>(
  ({ className, ...p }, ref) => (
    <textarea ref={ref} {...p} className={cn('w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos', className)} />
  ))
Textarea.displayName = 'Textarea'

export function Skeleton({ className }: { className?: string }) {
  return <div className={cn('animate-pulse rounded-lg bg-black/10 dark:bg-white/10', className)} />
}

export function Dialog({ open, onClose, title, children }:
  { open: boolean; onClose: () => void; title: string; children: React.ReactNode }) {
  if (!open) return null
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4" onClick={onClose}>
      <div role="dialog" aria-modal="true" className="w-full max-w-lg rounded-xl bg-[var(--surface)] border border-[var(--border)] shadow-xl"
           onClick={(e) => e.stopPropagation()}>
        <div className="flex items-center justify-between px-4 py-3 border-b border-[var(--border)]">
          <h2 className="font-bold text-sm">{title}</h2>
          <button onClick={onClose} aria-label="Tutup" className="cursor-pointer"><X size={18} /></button>
        </div>
        <div className="p-4">{children}</div>
      </div>
    </div>
  )
}
