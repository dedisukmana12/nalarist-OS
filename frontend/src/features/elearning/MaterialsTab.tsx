import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BookOpenCheck, Eye, FilePenLine, Paperclip, Plus, Search, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable, type PaginationState } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { MaterialDetailDialog, MaterialDialog } from './MaterialDialogs'
import { FormField, QueryError, formatDate, selectClass } from './ElearningShared'
import type { ElearningOverview, MaterialDetail, MaterialRow } from './types'

interface MaterialListResponse { items: MaterialRow[] }

export default function MaterialsTab({ options }: { options: ElearningOverview }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [page, setPage] = useState(1)
  const [search, setSearch] = useState('')
  const [classId, setClassId] = useState(0)
  const [mapelId, setMapelId] = useState(0)
  const [jenis, setJenis] = useState(0)
  const [status, setStatus] = useState('')
  const [editorOpen, setEditorOpen] = useState(false)
  const [editId, setEditId] = useState(0)
  const [detailId, setDetailId] = useState(0)
  const [deleting, setDeleting] = useState<MaterialRow | null>(null)
  const params = new URLSearchParams({ page: String(page), per_page: '20', search, id_kelas: String(classId), id_mapel: String(mapelId), jenis: String(jenis), status })
  const query = useQuery({
    queryKey: ['elearning-materials', page, search, classId, mapelId, jenis, status],
    queryFn: async () => apiFetch<MaterialListResponse>(`/elearning/materials?${params.toString()}`),
  })
  const detailQuery = useQuery({
    queryKey: ['elearning-material-detail', editId],
    queryFn: async () => (await apiFetch<MaterialDetail>(`/elearning/materials/detail?id_materi=${editId}`)).data,
    enabled: editorOpen && editId > 0,
  })
  const invalidate = () => { qc.invalidateQueries({ queryKey: ['elearning-materials'] }); qc.invalidateQueries({ queryKey: ['elearning-overview'] }) }
  const remove = useMutation({
    mutationFn: (id: number) => apiFetch('/elearning/materials/delete', { method: 'POST', body: { id_materi: id } }),
    onSuccess: (response) => { invalidate(); setDeleting(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const toggle = useMutation({
    mutationFn: async (row: MaterialRow) => {
      const detail = (await apiFetch<MaterialDetail>(`/elearning/materials/detail?id_materi=${row.id_materi}`)).data
      return apiFetch('/elearning/materials/save', { method: 'POST', body: {
        ...detail,
        status: detail.status ? 0 : 1,
        class_ids: detail.class_ids,
        jadwal: Object.fromEntries(detail.schedules.map((schedule) => [String(schedule.id_kelas), { jadwal_materi: schedule.jadwal_materi.slice(0, 10) }])),
      } })
    },
    onSuccess: (response) => { invalidate(); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const rows = query.data?.data.items ?? []
  const meta = query.data?.meta
  const pagination: PaginationState = { page, totalPages: meta?.total_pages ?? 1, total: meta?.total, perPage: meta?.per_page, onPageChange: setPage }
  const classMap = new Map(options.classes.map((item) => [item.id_kelas, item.nama_kelas]))
  const resetFilters = () => { setPage(1); setSearch(''); setClassId(0); setMapelId(0); setJenis(0); setStatus('') }
  const openEditor = (id = 0) => { setEditId(id); setEditorOpen(true) }

  return <div className="space-y-4">
    <QueryError error={query.error} />
    <QueryError error={detailQuery.error} />
    <Card>
      <CardHeader className="flex flex-wrap items-center justify-between gap-3"><span className="flex items-center gap-2"><BookOpenCheck size={16} /> Materi &amp; Tugas</span><Button size="sm" onClick={() => openEditor()}><Plus size={13} /> Tambah Materi / Tugas</Button></CardHeader>
      <div className="grid gap-3 border-b border-[var(--border)] p-3 sm:grid-cols-2 lg:grid-cols-6">
        <FormField label="Pencarian" className="lg:col-span-2"><div className="relative"><Search size={14} className="absolute left-3 top-2.5 text-[var(--muted)]" /><Input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1) }} placeholder="Judul atau kode materi" className="pl-9" /></div></FormField>
        <FormField label="Kelas"><select value={classId} onChange={(event) => { setClassId(Number(event.target.value)); setPage(1) }} className={selectClass}><option value={0}>Semua kelas</option>{options.classes.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField>
        <FormField label="Mapel"><select value={mapelId} onChange={(event) => { setMapelId(Number(event.target.value)); setPage(1) }} className={selectClass}><option value={0}>Semua mapel</option>{options.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>
        <FormField label="Jenis"><select value={jenis} onChange={(event) => { setJenis(Number(event.target.value)); setPage(1) }} className={selectClass}><option value={0}>Semua</option><option value={1}>Materi</option><option value={2}>Tugas</option></select></FormField>
        <FormField label="Status"><select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1) }} className={selectClass}><option value="">Semua</option><option value="1">Terbit</option><option value="0">Draf</option></select></FormField>
      </div>
      <div className="flex items-center justify-between px-4 py-2 text-xs text-[var(--muted)]"><span>{rows.length} materi pada halaman ini</span><button type="button" onClick={resetFilters} className="cursor-pointer font-semibold text-teal-nos">Reset filter</button></div>
      <DataTable<MaterialRow> rows={rows} getRowKey={(row) => row.id_materi} loading={query.isLoading} emptyTitle="Belum ada materi atau tugas" emptyDescription="Tambahkan materi/tugas untuk kelas dan mapel yang Anda ampu." pagination={pagination} columns={[
        { key: 'judul', header: 'Judul', render: (row) => <div><button type="button" onClick={() => setDetailId(row.id_materi)} className="cursor-pointer text-left font-bold text-teal-nos hover:underline">{row.judul_materi}</button><div className="text-xs text-[var(--muted)]">{row.kode_materi}</div></div> },
        { key: 'jenis', header: 'Jenis', render: (row) => <Badge tone={row.jenis === 2 ? 'warning' : 'info'}>{row.jenis === 2 ? 'Tugas' : 'Materi'}</Badge> },
        { key: 'mapel', header: 'Mapel / Guru', render: (row) => <div className="text-xs"><strong>{row.nama_mapel || '-'}</strong><div className="text-[var(--muted)]">{row.nama_guru || '-'}</div></div> },
        { key: 'kelas', header: 'Kelas', render: (row) => row.kelas_list.map((item) => classMap.get(item.id_kelas) || `#${item.id_kelas}`).join(', ') || '-' },
        { key: 'terbit', header: 'Terbit', render: (row) => <div className="text-xs">{formatDate(row.tgl_mulai)}{row.kelas_list[0] && <div className="text-[var(--muted)]">Jadwal: {formatDate(row.kelas_list[0].jadwal_materi)}</div>}</div> },
        { key: 'lampiran', header: 'Lampiran', render: (row) => row.file ? <a href={`/api/v1/elearning/file?type=material&id=${row.id_materi}`} aria-label="Unduh lampiran" className="inline-flex text-teal-nos"><Paperclip size={15} /></a> : <span className="text-[var(--muted)]">—</span> },
        { key: 'status', header: 'Status', render: (row) => <button type="button" onClick={() => toggle.mutate(row)} disabled={toggle.isPending} className="cursor-pointer" title="Klik untuk mengubah status"><Badge tone={row.status ? 'success' : 'neutral'}>{row.status ? 'Terbit' : 'Draf'}</Badge></button> },
        { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => setDetailId(row.id_materi)} aria-label="Lihat materi"><Eye size={14} /></Button><Button size="sm" variant="ghost" onClick={() => openEditor(row.id_materi)} aria-label="Edit materi"><FilePenLine size={14} /></Button><Button size="sm" variant="ghost" onClick={() => setDeleting(row)} aria-label="Hapus materi"><Trash2 size={14} className="text-red-600" /></Button></div> },
      ]} />
    </Card>
    <MaterialDialog open={editorOpen} onClose={() => { setEditorOpen(false); setEditId(0) }} options={options} record={editId > 0 ? detailQuery.data : null} />
    <MaterialDetailDialog open={detailId > 0} onClose={() => setDetailId(0)} id={detailId} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting.id_materi)} title="Hapus Materi / Tugas?" description="Materi, jadwal terbit, dan aktivitas siswa yang terkait akan dihapus." loading={remove.isPending} />
  </div>
}
