import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ArrowRightLeft, Download, Pencil, Plus, Trash2, Upload } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, Dialog, Input } from '../../components/ui/ui'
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
  const [unverifiedOnly, setUnverifiedOnly] = useState(false)
  const [exportStandard, setExportStandard] = useState<'nos' | 'dapodik' | 'emis'>('nos')
  const [dialogOpen, setDialogOpen] = useState(false)
  const [importOpen, setImportOpen] = useState(false)
  const [editing, setEditing] = useState<SiswaRow | null>(null)
  const [deleting, setDeleting] = useState<SiswaRow | null>(null)
  const [transferring, setTransferring] = useState<SiswaRow | null>(null)
  const [toClassId, setToClassId] = useState(0)
  const [transferReason, setTransferReason] = useState('')
  const stats = useQuery({ queryKey: ['master-stats'], queryFn: async () => (await apiFetch<MasterStats>('/master/stats')).data })
  const list = useMasterList<SiswaRow>('/master/siswa', { page, per_page: perPage, search: debounced, id_kelas: classFilter, status: statusFilter, angkatan, unverified: unverifiedOnly ? '1' : '' })
  const remove = useMutation({ mutationFn: (row: SiswaRow) => apiFetch('/master/siswa/delete', { method: 'POST', body: { id_siswa: row.id_siswa } }), onSuccess: (response) => { invalidateMaster(qc); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const transfer = useMutation({
    mutationFn: () => apiFetch('/master/siswa/pindah-rombel', { method: 'POST', body: { id_siswa: transferring?.id_siswa, to_kelas_id: toClassId, alasan: transferReason } }),
    onSuccess: (response) => { invalidateMaster(qc); setTransferring(null); setToClassId(0); setTransferReason(''); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const columns = [
    { key: 'nama', header: 'Siswa', render: (row: SiswaRow) => <div className="flex items-center gap-2">{row.foto && row.foto !== 'siswa.png' && <img src={`/${row.foto}`} alt="" className="h-8 w-8 rounded-full object-cover" />}<div><div className="flex flex-wrap items-center gap-1.5 font-bold"><span>{row.nama}</span>{row.identity_verified === 0 && <Badge tone="warning" title={row.identity_note || 'Identitas belum terverifikasi'}>Identitas Sementara</Badge>}</div><div className="text-xs text-[var(--muted)]">{row.username}</div></div></div> },
    { key: 'nis', header: 'NIS / NISN', render: (row: SiswaRow) => <span className="text-xs">{row.nis}<br />{row.nisn}</span> },
    { key: 'kelas', header: 'Kelas', render: (row: SiswaRow) => row.nama_kelas ? <Badge tone="info">{row.nama_kelas}</Badge> : <span className="text-xs text-[var(--muted)]">Belum ditempatkan</span> },
    { key: 'status', header: 'Status', render: (row: SiswaRow) => <Badge tone={row.status === 1 ? 'success' : row.status === 2 ? 'info' : 'warning'}>{studentStatusLabels[row.status] ?? 'Aktif'}</Badge> },
    ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: SiswaRow) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => { setTransferring(row); setToClassId(row.id_kelas || 0); setTransferReason('') }} title="Pindah rombel tanpa menghapus nilai"><ArrowRightLeft size={12} /> Pindah</Button><Button size="sm" variant="outline" onClick={() => { setEditing(row); setDialogOpen(true) }}><Pencil size={12} /> Edit</Button><Button size="sm" variant="danger" onClick={() => setDeleting(row)} aria-label={`Hapus siswa ${row.nama}`}><Trash2 size={12} /></Button></div> }] : []),
  ]
  return <div className="space-y-4">
    <Card>
      <div className="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--border)] p-3"><div><div className="text-sm font-bold">Data Peserta Didik</div><div className="text-xs text-[var(--muted)]">Master Siswa tunggal NOS — mendukung pemetaan, import &amp; export standar EMIS Kemenag dan Dapodik Kemendikdasmen</div></div><div className="flex flex-wrap items-center gap-2">{canManage && <Button size="sm" variant="outline" onClick={() => setImportOpen(true)}><Upload size={13} /> Import Dapodik / EMIS</Button>}<select value={exportStandard} onChange={(e) => setExportStandard(e.target.value as 'nos' | 'dapodik' | 'emis')} className={`${selectClass} w-auto text-xs`} aria-label="Standar export"><option value="nos">Format NOS</option><option value="dapodik">Standar Dapodik (F-PD)</option><option value="emis">Standar EMIS 4.0</option></select><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href={`/api/v1/master/siswa/export?format=xlsx&standard=${exportStandard}`}><Download size={13} /> Export XLSX</a><a className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1.5 text-xs font-semibold" href={`/api/v1/master/siswa/export?format=csv&standard=${exportStandard}`}><Download size={13} /> Export CSV</a>{canManage && <Button size="sm" onClick={() => { setEditing(null); setDialogOpen(true) }}><Plus size={14} /> Tambah Siswa</Button>}</div></div>
      <MasterControls search={search} onSearch={(value) => { setSearch(value); setPage(1) }} perPage={perPage} onPerPage={(value) => { setPerPage(value); setPage(1) }} onRefresh={() => list.refetch()} loading={list.isFetching}>
        <select value={classFilter} onChange={(event) => { setClassFilter(Number(event.target.value)); setPage(1) }} className={`${selectClass} w-auto`}><option value={0}>Semua Kelas</option>{stats.data?.kelas_options.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select>
        <select value={statusFilter} onChange={(event) => { setStatusFilter(Number(event.target.value)); setPage(1) }} className={`${selectClass} w-auto`}><option value={0}>Semua Status</option>{Object.entries(studentStatusLabels).map(([value, label]) => <option key={value} value={value}>{label}</option>)}</select>
        <input value={angkatan} onChange={(event) => { setAngkatan(event.target.value); setPage(1) }} placeholder="Angkatan" className={`${selectClass} w-32`} />
        <label className="flex items-center gap-1.5 text-xs font-semibold"><input type="checkbox" checked={unverifiedOnly} onChange={(e) => { setUnverifiedOnly(e.target.checked); setPage(1) }} /> Identitas Sementara</label>
      </MasterControls>
      <DataTable<SiswaRow> rows={list.data?.data.items ?? []} columns={columns} getRowKey={(row) => row.id_siswa} loading={list.isLoading} emptyTitle="Belum ada data siswa" pagination={buildPagination(list.data?.meta, page, setPage, list.isFetching)} />
      {list.error && <div className="p-4 text-sm text-red-600">{(list.error as Error).message}</div>}
    </Card>
    <Dialog open={importOpen} onClose={() => setImportOpen(false)} wide title="Import Dapodik / EMIS — Siswa"><SmartImportPanel entity="siswa" canManage={canManage} /></Dialog>
    <StudentDialog open={dialogOpen} onClose={() => { setDialogOpen(false); setEditing(null) }} studentId={editing?.id_siswa ?? 0} />
    <Dialog open={Boolean(transferring)} onClose={() => setTransferring(null)} title={`Pindah Rombel — ${transferring?.nama ?? ''}`}>
      <div className="space-y-3 p-1 text-xs">
        <p className="text-[var(--muted)]">Riwayat nilai TP, nilai akhir rapor, dan catatan wali kelas pada semester aktif akan <strong>otomatis ikut dipindahkan</strong> ke rombel baru.</p>
        <label className="block font-semibold">Rombel Tujuan
          <select value={toClassId} onChange={(e) => setToClassId(Number(e.target.value))} className={`${selectClass} mt-1 w-full`}>
            <option value={0}>Pilih rombel tujuan</option>
            {stats.data?.kelas_options.map((k) => <option key={k.id_kelas} value={k.id_kelas}>{k.nama_kelas}</option>)}
          </select>
        </label>
        <label className="block font-semibold">Alasan Mutasi<Input className="mt-1" value={transferReason} onChange={(e) => setTransferReason(e.target.value)} placeholder="Mis. Penyesuaian rombel / permintaan orang tua" /></label>
        <div className="flex justify-end gap-2 pt-2">
          <Button size="sm" variant="outline" onClick={() => setTransferring(null)}>Batal</Button>
          <Button size="sm" disabled={!toClassId || transfer.isPending} onClick={() => transfer.mutate()}>{transfer.isPending ? 'Memindahkan…' : 'Pindahkan Rombel'}</Button>
        </div>
      </div>
    </Dialog>
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Data Siswa?" description="Siswa dengan arsip buku induk tidak dapat dihapus permanen. Ubah statusnya menjadi keluar melalui tab Buku Induk." confirmLabel="Hapus" loading={remove.isPending} />
  </div>
}
