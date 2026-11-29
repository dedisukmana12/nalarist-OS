import { useEffect, useMemo, useState } from 'react'
import { DataTable, type DataTableColumn, type PaginationState } from '../../components/ui/DataTable'

export function FinanceDataTable<T>({ columns, rows, getRowKey, resetKey = '', loading = false, perPage = 20, emptyTitle = 'Belum ada data', emptyDescription }: {
  columns: Array<DataTableColumn<T>>
  rows: T[]
  getRowKey: (row: T) => React.Key
  resetKey?: string
  loading?: boolean
  perPage?: number
  emptyTitle?: string
  emptyDescription?: string
}) {
  const [page, setPage] = useState(1)
  useEffect(() => setPage(1), [resetKey])
  const totalPages = Math.max(1, Math.ceil(rows.length / perPage))
  const safePage = Math.min(page, totalPages)
  const visible = useMemo(() => rows.slice((safePage - 1) * perPage, safePage * perPage), [rows, safePage, perPage])
  const pagination: PaginationState = { page: safePage, totalPages, total: rows.length, perPage, onPageChange: setPage }
  return <DataTable columns={columns} rows={visible} getRowKey={getRowKey} loading={loading} emptyTitle={emptyTitle} emptyDescription={emptyDescription} pagination={pagination} />
}
