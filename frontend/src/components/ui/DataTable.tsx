import * as React from 'react'
import { ChevronLeft, ChevronRight } from 'lucide-react'
import { cn } from '../../lib/utils'
import { Button, EmptyState, Skeleton } from './ui'

export interface PaginationState {
  page: number
  totalPages: number
  total?: number
  perPage?: number
  onPageChange: (page: number) => void
  disabled?: boolean
}

export function Pagination({ page, totalPages, total, perPage, onPageChange, disabled }: PaginationState) {
  const safeTotalPages = Math.max(1, totalPages)
  return (
    <div className="flex flex-wrap items-center justify-between gap-3 border-t border-[var(--border)] px-4 py-3 text-xs text-[var(--muted)]">
      <div>
        {typeof total === 'number' && <span>Total <strong>{total.toLocaleString('id-ID')}</strong> data</span>}
        {typeof total === 'number' && typeof perPage === 'number' && <span> • {perPage} per halaman</span>}
        <span className={typeof total === 'number' ? 'ml-2' : ''}>
          Halaman <strong>{page}</strong> dari <strong>{safeTotalPages}</strong>
        </span>
      </div>
      <div className="flex items-center gap-2">
        <Button
          type="button"
          size="sm"
          variant="outline"
          disabled={disabled || page <= 1}
          onClick={() => onPageChange(Math.max(1, page - 1))}
          aria-label="Halaman sebelumnya"
        >
          <ChevronLeft size={14} /> Sebelumnya
        </Button>
        <Button
          type="button"
          size="sm"
          variant="outline"
          disabled={disabled || page >= safeTotalPages}
          onClick={() => onPageChange(Math.min(safeTotalPages, page + 1))}
          aria-label="Halaman berikutnya"
        >
          Berikutnya <ChevronRight size={14} />
        </Button>
      </div>
    </div>
  )
}

export interface DataTableColumn<T> {
  key: string
  header: React.ReactNode
  render: (row: T) => React.ReactNode
  className?: string
  headerClassName?: string
}

export function DataTable<T>({
  columns,
  rows,
  getRowKey,
  loading = false,
  emptyTitle = 'Belum ada data',
  emptyDescription,
  emptyAction,
  pagination,
  className,
}: {
  columns: Array<DataTableColumn<T>>
  rows: T[]
  getRowKey: (row: T) => React.Key
  loading?: boolean
  emptyTitle?: string
  emptyDescription?: string
  emptyAction?: React.ReactNode
  pagination?: PaginationState
  className?: string
}) {
  const columnCount = Math.max(1, columns.length)

  return (
    <div className={cn('overflow-hidden rounded-2xl border border-[var(--border)] bg-[var(--surface)]', className)}>
      <div className="overflow-x-auto">
        <table>
          <thead>
            <tr>
              {columns.map((column) => (
                <th key={column.key} className={column.headerClassName}>{column.header}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {loading ? (
              Array.from({ length: 5 }, (_, rowIndex) => (
                <tr key={`skeleton-${rowIndex}`}>
                  {columns.map((column) => (
                    <td key={column.key}><Skeleton className="h-5 w-full" /></td>
                  ))}
                </tr>
              ))
            ) : rows.length === 0 ? (
              <tr>
                <td colSpan={columnCount}>
                  <EmptyState title={emptyTitle} description={emptyDescription} action={emptyAction} />
                </td>
              </tr>
            ) : (
              rows.map((row) => (
                <tr key={getRowKey(row)}>
                  {columns.map((column) => (
                    <td key={column.key} className={column.className}>{column.render(row)}</td>
                  ))}
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
      {pagination && <Pagination {...pagination} disabled={pagination.disabled || loading} />}
    </div>
  )
}
