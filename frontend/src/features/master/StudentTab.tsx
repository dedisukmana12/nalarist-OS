import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, Pencil, Plus, Trash2, Upload } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, Dialog } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { buildPagination, invalidateMaster, MasterControls, selectClass, useDebounced, useMasterList } from './MasterShared'
import StudentDialog from './StudentDialog'
import { studentStatusLabels, type MasterStats, type SiswaRow } from './types'
import SmartImportPanel from './SmartImportPanel'

export default function StudentTab({ canManage }: { canManage: boolean }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [search, setSearch] = useState('')
  const debounced = useDebounced(search)
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(20)
  const [classFilter, setClassFilter] = useState(0)
  const [statusFilter, setStatusFilter] = useState(0)
  const [angkatan, setAngkatan] = useState('')
  const [dialogOpen, setDialogOpen] = useState(false)
  const [importOpen, setImportOpen] = useState(false)
  const [editing, setEditing] = useState<SiswaRow | null>(null)
  const [deleting, setDeleting] = useState<SiswaRow | null>(null)
  const stats = useQuery({ queryKey: ['master-stats'], queryFn: async () => (await apiFetch<MasterStats>('/master/stats')).data })
  const list = useMasterList<SiswaRow>('/master/siswa', { page, per_page: perPage, search: debounced, id_kelas: classFilter, status: statusFilter, angkatan })
  const remove = useMutation({ mutationFn: (row: SiswaRow) => apiFetch('/master/siswa/delete', { method: 'POST', body: { id_siswa: row.id_siswa } }), onSuccess: (response) => { invalidateMaster(qc); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const columns = [
    { key: 'nama', header: 'Siswa', render: (row: SiswaRow) => <div className="flex items-center gap-2">{row.foto && row.foto !== 'siswa.png' && <img src={`/${row.foto}`} alt="" className="h-8 w-8 rounded-full object-cover" />}<div><div className="font-bold">{row.nama}</div><div className="text-xs text-[var(--muted)]">{row.username}</div></div></div> },
    { key: 'nis', header: 'NIS / NISN', render: (row: SiswaRow) => <span className="text-xs">{row.nis}<br />{row.nisn}</span> },
    { key: 'kelas', header: 'Kelas', render: (row: SiswaRow) => row.nama_kelas ? <Badge tone="info">{row.nama_kelas}</Badge> : <span className="text-xs text-[var(--muted)]">Belum ditempatkan</span> },
    { key: 'status', header: 'Status', render: (row: SiswaRow) => <Badge tone={row.status === 1 ? 'success' : row.status === 2 ? 'info' : 'warning'}>{studentStatusLabels[row.status] ?? 'Aktif'}</Badge> },
    ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: SiswaRow) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => { setEditing(row); setDialogOpen(true) }}><Pencil size={12} /> Edit</Button><Button size="sm" variant="danger" onClick={() => setDeleting(row)} aria-label={`Hapus siswa ${row.nama}`}><Trash2 size={12} /></Button></div> }] : []),
  ]
  return <div className="space-y-4">
    <Card>
      <div className="flex items-center justify-between border-b border-[var(--border)] p-3"><div><div className="text-sm font-bold">Data Peserta Didik</div><div className="text-xs text-[var(--muted)]">Biodata, NIS/NISN, rombel, dan status akademik</div></div><div className="flex flex-wrap items-center gap-2">{canManage && <Button size="sm" variant="outline" onClick={() => setImportOpen(true)}><Upload size={13} /> Import Dapodik / EMIS</Button>}<a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href="/api/v1/master/siswa/export?format=xlsx"><Download size={13} /> Export XLSX</a><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href="/api/v1/master/siswa/export?format=csv"><Download size={13} /> Export CSV</a>{canManage && <Button size="sm" onClick={() => { setEditing(null); setDialogOpen(true) }}><Plus size={14} /> Tambah Siswa</Button>}</div></div>
      <MasterControls search={search} onSearch={(value) => { setSearch(value); setPage(1) }} perPage={perPage} onPerPage={(value) => { setPerPage(value); setPage(1) }} onRefresh={() => list.refetch()} loading={list.isFetching}>
        <select value={classFilter} onChange={(event) => { setClassFilter(Number(event.target.value)); setPage(1) }} className={`${selectClass} w-auto`}><option value={0}>Semua Kelas</option>{stats.data?.kelas_options.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select>
        <select value={statusFilter} onChange={(event) => { setStatusFilter(Number(event.target.value)); setPage(1) }} className={`${selectClass} w-auto`}><option value={0}>Semua Status</option>{Object.entries(studentStatusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select>
        <input value={angkatan} onChange={(event) => { setAngkatan(event.target.value); setPage(1) }} placeholder="Angkatan" className={`${selectClass} w-32`} />
      </MasterControls>
      <DataTable<SiswaRow> rows={list.data?.data.items ?? []} columns={columns} getRowKey={(row) => row.id_siswa} loading={list.isLoading} emptyTitle="Belum ada data siswa" pagination={buildPagination(list.data?.meta, page, setPage, list.isFetching)} />
      {list.error && <div className="p-4 text-sm text-red-600">{(list.error as Error).message}</div>}
    </Card>
    <Dialog open={importOpen} onClose={() => setImportOpen(false)} wide title="Import Dapodik / EMIS — Siswa"><SmartImportPanel entity="siswa" canManage={canManage} /></Dialog>
    <StudentDialog open={dialogOpen} onClose={() => { setDialogOpen(false); setEditing(null) }} studentId={editing?.id_siswa ?? 0} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Data Siswa?" description="Siswa dengan arsip buku induk tidak dapat dihapus permanen. Ubah statusnya menjadi keluar melalui tab Buku Induk." confirmLabel="Hapus" loading={remove.isPending} />
  </div>
}
