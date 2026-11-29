import type { ReactNode } from 'react'
import { Button, Dialog } from './ui'

export function ConfirmDialog({
  open,
  onClose,
  onConfirm,
  title,
  description,
  children,
  confirmLabel = 'Lanjutkan',
  cancelLabel = 'Batal',
  variant = 'danger',
  loading = false,
}: {
  open: boolean
  onClose: () => void
  onConfirm: () => void
  title: string
  description?: string
  children?: ReactNode
  confirmLabel?: string
  cancelLabel?: string
  variant?: 'danger' | 'primary' | 'success'
  loading?: boolean
}) {
  return (
    <Dialog open={open} onClose={loading ? () => undefined : onClose} title={title}>
      <div className="space-y-4">
        {description && <p className="text-sm text-[var(--muted)]">{description}</p>}
        {children}
        <div className="flex justify-end gap-2">
          <Button type="button" variant="outline" onClick={onClose} disabled={loading}>
            {cancelLabel}
          </Button>
          <Button type="button" variant={variant} onClick={onConfirm} disabled={loading}>
            {loading ? 'Memproses…' : confirmLabel}
          </Button>
        </div>
      </div>
    </Dialog>
  )
}
