import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { CalendarCheck, Pencil, Plus, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { DataTable } from '../../components/ui/DataTable'
import { useToast } from '../../components/ui/Toast'
import { buildPagination, invalidateMaster, MasterControls, useDebounced, useMasterList } from './MasterShared'
import { PeriodDialog } from './MasterDialogs'
import type { PeriodSmt, PeriodTp } from './types'

type PeriodRow = PeriodTp | PeriodSmt
type Segment = 'tp' | 'smt'
type Confirm = { type: 'active' | 'delete'; segment: Segment; row: PeriodRow } | null

export default function AcademicTab({ canManage }: { canManage: boolean }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [segment, setSegment] = useState<Segment>('tp')
  const [search, setSearch] = useState('')
  const debounced = useDebounced(search)
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(20)
  const [dialogOpen, setDialogOpen] = useState(false)
  const [editing, setEditing] = useState<PeriodRow | null>(null)
  const [confirm, setConfirm] = useState<Confirm>(null)
  const list = useMasterList<PeriodRow>(`/master/${segment}`, { page, per_page: perPage, search: debounced })
  const rows = list.data?.data.items ?? []

  const action = useMutation({
    mutationFn: ({ type, row, segment: targetSegment }: NonNullable<Confirm>) => {
      const key = targetSegment === 'tp' ? 'id_tp' : 'id_smt'
      const id = targetSegment === 'tp' ? (row as PeriodTp).id_tp : (row as PeriodSmt).id_smt
      return apiFetch(type === 'active' ? `/master/${targetSegment}/set-active` : `/master/${targetSegment}/delete`, { method: 'POST', body: { [key]: id } })
    },
    onSuccess: (response) => { invalidateMaster(qc); toast(response.message, 'success'); setConfirm(null) },
    onError: (error: Error) => toast(error.message, 'error'),
  })

  function openDialog(row: PeriodRow | null) { setEditing(row); setDialogOpen(true) }
  function switchSegment(next: Segment) { setSegment(next); setPage(1); setSearch('') }
  const columns = [
    { key: 'nama', header: segment === 'tp' ? 'Tahun Pelajaran' : 'Semester', render: (row: PeriodRow) => <div><div className="font-bold">{segment === 'tp' ? (row as PeriodTp).tahun : `${(row as PeriodSmt).smt} — ${(row as PeriodSmt).nama_smt}`}</div><div className="text-xs text-[var(--muted)]">ID {segment === 'tp' ? (row as PeriodTp).id_tp : (row as PeriodSmt).id_smt}</div></div> },
    { key: 'status', header: 'Status', render: (row: PeriodRow) => Number(row.active) === 1 ? <Badge tone="success">Aktif</Badge> : <Badge tone="neutral">Tidak aktif</Badge> },
    ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: PeriodRow) => <div className="flex justify-end gap-1.5">
      {Number(row.active) !== 1 && <Button size="sm" variant="outline" onClick={() => setConfirm({ type: 'active', segment, row })}><CalendarCheck size={12} /> Jadikan Aktif</Button>}
      <Button size="sm" variant="outline" onClick={() => openDialog(row)} aria-label="Edit periode"><Pencil size={12} /></Button>
      <Button size="sm" variant="danger" disabled={Number(row.active) === 1} onClick={() => setConfirm({ type: 'delete', segment, row })} aria-label="Hapus periode"><Trash2 size={12} /></Button>
    </div> }] : []),
  ]

  return <Card>
    <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--border)] p-3">
      <div className="flex gap-2"><Button size="sm" variant={segment === 'tp' ? 'primary' : 'outline'} onClick={() => switchSegment('tp')}>Tahun Pelajaran</Button><Button size="sm" variant={segment === 'smt' ? 'primary' : 'outline'} onClick={() => switchSegment('smt')}>Semester</Button></div>
      {canManage && <Button size="sm" onClick={() => openDialog(null)}><Plus size={14} /> Tambah {segment === 'tp' ? 'Tahun' : 'Semester'}</Button>}
    </div>
    <MasterControls search={search} onSearch={(value) => { setSearch(value); setPage(1) }} perPage={perPage} onPerPage={(value) => { setPerPage(value); setPage(1) }} onRefresh={() => list.refetch()} loading={list.isFetching} />
    {list.isLoading ? <div className="p-6 text-sm text-[var(--muted)]">Memuat periode…</div> : list.error ? <div className="p-6 text-sm text-red-600">{(list.error as Error).message}</div> : <>
      <DataTable<PeriodRow> rows={rows} columns={columns} getRowKey={(row) => segment === 'tp' ? (row as PeriodTp).id_tp : (row as PeriodSmt).id_smt} emptyTitle="Belum ada periode" pagination={buildPagination(list.data?.meta, page, setPage, list.isFetching)} />
    </>}
    <PeriodDialog open={dialogOpen} onClose={() => { setDialogOpen(false); setEditing(null) }} resource={segment} record={editing} />
    <ConfirmDialog open={Boolean(confirm)} onClose={() => setConfirm(null)} onConfirm={() => confirm && action.mutate(confirm)} title={confirm?.type === 'active' ? 'Jadikan Periode Aktif?' : 'Hapus Periode?'} description={confirm?.type === 'active' ? 'Seluruh modul akan membaca periode yang dipilih.' : 'Periode yang masih digunakan tidak dapat dihapus.'} confirmLabel={confirm?.type === 'active' ? 'Jadikan Aktif' : 'Hapus'} loading={action.isPending} />
  </Card>
}
