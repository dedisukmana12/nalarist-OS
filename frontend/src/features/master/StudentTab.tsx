import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, Eye, FileSpreadsheet, Pencil, Plus, Trash2, Upload } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Card } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { ApiRowError, buildPagination, invalidateMaster, MasterControls, selectClass, useDebounced, useMasterList } from './MasterShared'
import StudentDialog from './StudentDialog'
import { studentStatusLabels, type ImportReport, type MasterStats, type SiswaRow } from './types'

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
  const [editing, setEditing] = useState<SiswaRow | null>(null)
  const [deleting, setDeleting] = useState<SiswaRow | null>(null)
  const [importFile, setImportFile] = useState<File | null>(null)
  const [report, setReport] = useState<ImportReport | null>(null)
  const stats = useQuery({ queryKey: ['master-stats'], queryFn: async () => (await apiFetch<MasterStats>('/master/stats')).data })
  const list = useMasterList<SiswaRow>('/master/siswa', { page, per_page: perPage, search: debounced, id_kelas: classFilter, status: statusFilter, angkatan })
  const remove = useMutation({ mutationFn: (row: SiswaRow) => apiFetch('/master/siswa/delete', { method: 'POST', body: { id_siswa: row.id_siswa } }), onSuccess: (response) => { invalidateMaster(qc); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const runImport = useMutation({
    mutationFn: async (dryRun: boolean) => {
      if (!importFile) throw new Error('Pilih berkas CSV atau XLSX terlebih dahulu.')
      const form = new FormData(); form.append('file', importFile); form.append('dry_run', dryRun ? '1' : '0')
      const response = await apiUpload<ImportReport>('/master/siswa/import', form)
      setReport(response.data)
      if (!dryRun) invalidateMaster(qc)
      return response
    },
    onSuccess: (response, dryRun) => toast(response.message, dryRun ? 'info' : 'success'),
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const columns = [
    { key: 'nama', header: 'Siswa', render: (row: SiswaRow) => <div className="flex items-center gap-2">{row.foto && row.foto !== 'siswa.png' && <img src={`/${row.foto}`} alt="" className="h-8 w-8 rounded-full object-cover" />}<div><div className="font-bold">{row.nama}</div><div className="text-xs text-[var(--muted)]">{row.username}</div></div></div> },
    { key: 'nis', header: 'NIS / NISN', render: (row: SiswaRow) => <span className="text-xs">{row.nis}<br />{row.nisn}</span> },
    { key: 'kelas', header: 'Kelas', render: (row: SiswaRow) => row.nama_kelas ? <Badge tone="info">{row.nama_kelas}</Badge> : <span className="text-xs text-[var(--muted)]">Belum ditempatkan</span> },
    { key: 'status', header: 'Status', render: (row: SiswaRow) => <Badge tone={row.status === 1 ? 'success' : row.status === 2 ? 'info' : 'warning'}>{studentStatusLabels[row.status] ?? 'Aktif'}</Badge> },
    ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: SiswaRow) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => { setEditing(row); setDialogOpen(true) }}><Pencil size={12} /> Edit</Button><Button size="sm" variant="danger" onClick={() => setDeleting(row)} aria-label={`Hapus siswa ${row.nama}`}><Trash2 size={12} /></Button></div> }] : []),
  ]
  return <div className="space-y-4">
    {canManage && <Card className="p-4"><div className="flex flex-wrap items-start justify-between gap-3"><div><div className="flex items-center gap-2 text-sm font-bold"><FileSpreadsheet size={16} className="text-teal-nos" /> Import & Export Massal</div><p className="mt-1 text-xs text-[var(--muted)]">Native CSV/XLSX tanpa PhpSpreadsheet. Pratinjau menampilkan error per baris sebelum penyimpanan.</p></div><div className="flex flex-wrap gap-2"><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href="/api/v1/master/siswa/template?format=xlsx"><Download size={13} /> Template XLSX</a><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href="/api/v1/master/siswa/export?format=xlsx"><Download size={13} /> Export XLSX</a><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href="/api/v1/master/siswa/export?format=csv"><Download size={13} /> Export CSV</a></div></div>
      <div className="mt-3 flex flex-wrap items-center gap-2"><input type="file" accept=".csv,.xlsx" onChange={(event) => { setImportFile(event.target.files?.[0] ?? null); setReport(null) }} className="text-xs" /><Button size="sm" variant="outline" disabled={!importFile || runImport.isPending} onClick={() => runImport.mutate(true)}><Eye size={13} /> Pratinjau</Button><Button size="sm" disabled={!importFile || runImport.isPending} onClick={() => runImport.mutate(false)}><Upload size={13} /> Simpan Import</Button></div>
      <ApiRowError error={runImport.error} />
      {report && <div className="mt-3 rounded-lg border border-[var(--border)] p-3 text-xs"><div className="flex flex-wrap gap-3 font-bold"><span>{report.total_rows} baris</span><span className="text-emerald-600">{report.valid_count} valid</span><span className="text-red-600">{report.invalid_count} error</span><span>{report.created} dibuat</span><span>{report.updated} diperbarui</span></div>{report.errors.length > 0 && <div className="mt-2 max-h-40 overflow-y-auto"><table className="w-full"><thead><tr><th className="text-left">Baris</th><th className="text-left">NIS / Nama</th><th className="text-left">Error</th></tr></thead><tbody>{report.errors.map((item) => <tr key={item.row}><td>{item.row}</td><td>{item.nis || item.nama || '-'}</td><td>{Object.entries(item.messages).map(([field, messages]) => <div key={field}><strong>{field}:</strong> {messages.join(', ')}</div>)}</td></tr>)}</tbody></table></div>}</div>}
    </Card>}
    <Card>
      <div className="flex items-center justify-between border-b border-[var(--border)] p-3"><div><div className="text-sm font-bold">Data Peserta Didik</div><div className="text-xs text-[var(--muted)]">Biodata, NIS/NISN, rombel, dan status akademik</div></div>{canManage && <Button size="sm" onClick={() => { setEditing(null); setDialogOpen(true) }}><Plus size={14} /> Tambah Siswa</Button>}</div>
      <MasterControls search={search} onSearch={(value) => { setSearch(value); setPage(1) }} perPage={perPage} onPerPage={(value) => { setPerPage(value); setPage(1) }} onRefresh={() => list.refetch()} loading={list.isFetching}>
        <select value={classFilter} onChange={(event) => { setClassFilter(Number(event.target.value)); setPage(1) }} className={`${selectClass} w-auto`}><option value={0}>Semua Kelas</option>{stats.data?.kelas_options.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select>
        <select value={statusFilter} onChange={(event) => { setStatusFilter(Number(event.target.value)); setPage(1) }} className={`${selectClass} w-auto`}><option value={0}>Semua Status</option>{Object.entries(studentStatusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select>
        <input value={angkatan} onChange={(event) => { setAngkatan(event.target.value); setPage(1) }} placeholder="Angkatan" className={`${selectClass} w-32`} />
      </MasterControls>
      <DataTable<SiswaRow> rows={list.data?.data.items ?? []} columns={columns} getRowKey={(row) => row.id_siswa} loading={list.isLoading} emptyTitle="Belum ada data siswa" pagination={buildPagination(list.data?.meta, page, setPage, list.isFetching)} />
      {list.error && <div className="p-4 text-sm text-red-600">{(list.error as Error).message}</div>}
    </Card>
    <StudentDialog open={dialogOpen} onClose={() => { setDialogOpen(false); setEditing(null) }} studentId={editing?.id_siswa ?? 0} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Data Siswa?" description="Siswa dengan arsip buku induk tidak dapat dihapus permanen. Ubah statusnya menjadi keluar melalui tab Buku Induk." confirmLabel="Hapus" loading={remove.isPending} />
  </div>
}
