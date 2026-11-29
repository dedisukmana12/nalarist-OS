import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Pencil, Plus, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card } from '../../components/ui/ui'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { buildPagination, invalidateMaster, MasterControls, useDebounced, useMasterList } from './MasterShared'
import { ReferenceDialog } from './MasterDialogs'
import type { EkstraRow, JurusanRow, MapelRow } from './types'

type Resource = 'jurusan' | 'mapel' | 'ekstra'
type Row = JurusanRow | MapelRow | EkstraRow

export default function CurriculumTab({ resource, canManage }: { resource: Resource; canManage: boolean }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [search, setSearch] = useState('')
  const debounced = useDebounced(search)
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(20)
  const [dialogOpen, setDialogOpen] = useState(false)
  const [editing, setEditing] = useState<Row | null>(null)
  const [deleting, setDeleting] = useState<Row | null>(null)
  const list = useMasterList<Row>(`/master/${resource}`, { page, per_page: perPage, search: debounced })
  const rows = list.data?.data.items ?? []
  const idKey = resource === 'jurusan' ? 'id_jurusan' : resource === 'mapel' ? 'id_mapel' : 'id_ekstra'
  const title = resource === 'jurusan' ? 'Jurusan' : resource === 'mapel' ? 'Mata Pelajaran' : 'Ekstrakurikuler'
  const rowId = (row: Row) => resource === 'jurusan' ? (row as JurusanRow).id_jurusan : resource === 'mapel' ? (row as MapelRow).id_mapel : (row as EkstraRow).id_ekstra

  const remove = useMutation({
    mutationFn: (row: Row) => apiFetch(`/master/${resource}/delete`, { method: 'POST', body: { [idKey]: rowId(row) } }),
    onSuccess: (response) => { invalidateMaster(qc); setDeleting(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })

  const columns: Array<DataTableColumn<Row>> = [
    { key: 'nama', header: title, render: (row) => <div><div className="font-bold">{resource === 'jurusan' ? (row as JurusanRow).nama_jurusan : resource === 'mapel' ? (row as MapelRow).nama_mapel : (row as EkstraRow).nama_ekstra}</div><div className="text-xs text-[var(--muted)]">{resource === 'jurusan' ? (row as JurusanRow).mapel_peminatan || 'Tanpa peminatan' : resource === 'mapel' ? `Kode ${(row as MapelRow).kode}` : `Kode ${(row as EkstraRow).kode_ekstra}`}</div></div> },
    ...(resource === 'mapel' ? [{ key: 'kelompok', header: 'Kelompok', render: (row: Row) => <Badge tone="info">{(row as MapelRow).kelompok}</Badge> }, { key: 'bobot', header: 'Bobot P / K', render: (row: Row) => `${(row as MapelRow).bobot_p} / ${(row as MapelRow).bobot_k}` }] : []),
    ...(resource === 'jurusan' ? [{ key: 'status', header: 'Status', render: (row: Row) => <Badge tone={(row as JurusanRow).status ? 'success' : 'neutral'}>{(row as JurusanRow).status ? 'Aktif' : 'Nonaktif'}</Badge> }] : []),
    ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: Row) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => { setEditing(row); setDialogOpen(true) }}><Pencil size={12} /> Edit</Button>{((resource !== 'mapel' || Number((row as MapelRow).deletable) === 1) && (resource !== 'jurusan' || Number((row as JurusanRow).deletable) === 1)) && <Button size="sm" variant="danger" onClick={() => setDeleting(row)} aria-label={`Hapus ${title}`}><Trash2 size={12} /></Button>}</div> }] : []),
  ]

  return <Card>
    <div className="flex items-center justify-between border-b border-[var(--border)] p-3"><div><div className="text-sm font-bold">Daftar {title}</div><div className="text-xs text-[var(--muted)]">Data referensi kurikulum sekolah</div></div>{canManage && <Button size="sm" onClick={() => { setEditing(null); setDialogOpen(true) }}><Plus size={14} /> Tambah {title}</Button>}</div>
    <MasterControls search={search} onSearch={(value) => { setSearch(value); setPage(1) }} perPage={perPage} onPerPage={(value) => { setPerPage(value); setPage(1) }} onRefresh={() => list.refetch()} loading={list.isFetching} />
    <DataTable<Row> rows={rows} columns={columns} getRowKey={rowId} loading={list.isLoading} emptyTitle={`Belum ada ${title}`} pagination={buildPagination(list.data?.meta, page, setPage, list.isFetching)} />
    {list.error && <div className="p-4 text-sm text-red-600">{(list.error as Error).message}</div>}
    <ReferenceDialog open={dialogOpen} onClose={() => { setDialogOpen(false); setEditing(null) }} resource={resource} record={editing} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title={`Hapus ${title}?`} description="Data yang masih digunakan oleh modul lain tidak dapat dihapus." confirmLabel="Hapus" loading={remove.isPending} />
  </Card>
}
