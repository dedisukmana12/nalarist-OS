import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, Eye, FileCheck2, FilePenLine, Paperclip, Plus, Search, Send, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Input } from '../../components/ui/ui'
import { DataTable, type PaginationState } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { PerangkatDetailDialog, PerangkatDialog, VerifyDialog } from './PerangkatDialogs'
import { FormField, QueryError, download, formatDate, selectClass } from './KurikulumShared'
import type { KurikulumOptions, PerangkatAjar } from './types'

export default function PerangkatTab({ canManage, guruId }: { canManage: boolean; guruId: number }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const [page, setPage] = useState(1); const [search, setSearch] = useState(''); const [status, setStatus] = useState('')
  const [guru, setGuru] = useState(0); const [mapel, setMapel] = useState(0); const [fase, setFase] = useState('')
  const [editorOpen, setEditorOpen] = useState(false); const [editId, setEditId] = useState(0)
  const [detailId, setDetailId] = useState(0); const [verifyId, setVerifyId] = useState(0); const [deleting, setDeleting] = useState<PerangkatAjar | null>(null)
  const optionsQuery = useQuery({ queryKey: ['kurikulum-options'], queryFn: async () => (await apiFetch<KurikulumOptions>('/kurikulum/options')).data })
  const params = new URLSearchParams({ page: String(page), per_page: '20', search, status, id_guru: String(guru), id_mapel: String(mapel), fase })
  const query = useQuery({ queryKey: ['kurikulum-perangkat', page, search, status, guru, mapel, fase], queryFn: async () => apiFetch<{ items: PerangkatAjar[] }>(`/kurikulum/perangkat?${params.toString()}`) })
  const detailQuery = useQuery({ queryKey: ['kurikulum-perangkat-detail', editId], queryFn: async () => (await apiFetch<PerangkatAjar>(`/kurikulum/perangkat/detail?id=${editId}`)).data, enabled: editorOpen && editId > 0 })
  const invalidate = () => { qc.invalidateQueries({ queryKey: ['kurikulum-perangkat'] }); qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }) }
  const remove = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/perangkat/delete', { method: 'POST', body: { id } }), onSuccess: (response) => { invalidate(); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const submit = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/perangkat/submit', { method: 'POST', body: { id } }), onSuccess: (response) => { invalidate(); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const rows = query.data?.data.items ?? []; const meta = query.data?.meta
  const pagination: PaginationState = { page, totalPages: meta?.total_pages ?? 1, total: meta?.total, perPage: meta?.per_page, onPageChange: setPage }
  const openEditor = (id = 0) => { setEditId(id); setEditorOpen(true) }
  const statusTone = (value: string) => value === 'disahkan' ? 'success' : value === 'revisi' ? 'danger' : value === 'diajukan' ? 'warning' : 'neutral'
  return <div className="space-y-4">
    <QueryError error={query.error} /><QueryError error={optionsQuery.error} /><QueryError error={detailQuery.error} />
    <Card><CardHeader className="flex flex-wrap items-center justify-between gap-3"><span className="flex items-center gap-2"><FileCheck2 size={16} /> Perangkat Ajar Guru</span><Button size="sm" onClick={() => openEditor()}><Plus size={13} /> Tambah Perangkat Ajar</Button></CardHeader>
      <div className="grid gap-3 border-b border-[var(--border)] p-3 sm:grid-cols-2 lg:grid-cols-6">
        <FormField label="Pencarian" className="lg:col-span-2"><div className="relative"><Search size={14} className="absolute left-3 top-2.5 text-[var(--muted)]" /><Input value={search} onChange={(event) => { setSearch(event.target.value); setPage(1) }} className="pl-9" placeholder="Judul, guru, atau mapel" /></div></FormField>
        <FormField label="Status"><select value={status} onChange={(event) => { setStatus(event.target.value); setPage(1) }} className={selectClass}><option value="">Semua</option>{['draft', 'diajukan', 'revisi', 'disahkan'].map((item) => <option key={item} value={item}>{item}</option>)}</select></FormField>
        {canManage && <FormField label="Guru"><select value={guru} onChange={(event) => { setGuru(Number(event.target.value)); setPage(1) }} className={selectClass}><option value={0}>Semua guru</option>{optionsQuery.data?.gurus.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField>}
        <FormField label="Mapel"><select value={mapel} onChange={(event) => { setMapel(Number(event.target.value)); setPage(1) }} className={selectClass}><option value={0}>Semua mapel</option>{optionsQuery.data?.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>
        <FormField label="Fase"><select value={fase} onChange={(event) => { setFase(event.target.value); setPage(1) }} className={selectClass}><option value="">Semua</option><option value="E">E</option><option value="F">F</option></select></FormField>
      </div>
      <DataTable<PerangkatAjar> rows={rows} getRowKey={(row) => row.id} loading={query.isLoading} emptyTitle="Belum ada perangkat ajar" emptyDescription="Buat perangkat ajar untuk mapel yang Anda ampu." pagination={pagination} columns={[
        { key: 'judul', header: 'Judul & Jenis', render: (row) => <div><button type="button" onClick={() => setDetailId(row.id)} className="cursor-pointer text-left font-bold text-teal-nos hover:underline">{row.judul}</button><div className="text-xs text-[var(--muted)]">{row.jenis.toUpperCase()} • Fase {row.fase} • {row.tingkat}</div></div> },
        { key: 'guru', header: 'Guru / Mapel', render: (row) => <div className="text-xs"><strong>{row.nama_mapel || '-'}</strong><div className="text-[var(--muted)]">{row.nama_guru || '-'}</div></div> },
        { key: 'status', header: 'Verifikasi', render: (row) => <div><Badge tone={statusTone(row.status_verifikasi)}>{row.status_verifikasi}</Badge>{row.catatan_wakamad && <div className="mt-1 max-w-48 truncate text-[11px] text-[var(--muted)]" title={row.catatan_wakamad}>{row.catatan_wakamad}</div>}</div> },
        { key: 'berkas', header: 'Berkas', render: (row) => row.file_path ? <a href={`/api/v1/kurikulum/perangkat/file?id=${row.id}`} aria-label="Unduh berkas" className="inline-flex text-teal-nos"><Paperclip size={15} /></a> : '-' },
        { key: 'tanggal', header: 'Diperbarui', render: (row) => formatDate(row.verified_at || row.updated_at) },
        { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex flex-wrap gap-1"><Button size="sm" variant="ghost" onClick={() => setDetailId(row.id)} aria-label="Detail"><Eye size={14} /></Button><Button size="sm" variant="ghost" onClick={() => openEditor(row.id)} aria-label="Edit"><FilePenLine size={14} /></Button>{row.status_verifikasi !== 'disahkan' && row.status_verifikasi !== 'diajukan' && <Button size="sm" variant="outline" disabled={submit.isPending} onClick={() => submit.mutate(row.id)}><Send size={12} /> Ajukan</Button>}<Button size="sm" variant="ghost" onClick={() => download(`/kurikulum/perangkat/export-docx?id=${row.id}`)} aria-label="Ekspor DOCX"><Download size={14} /></Button>{canManage && <Button size="sm" variant="outline" onClick={() => setVerifyId(row.id)}>Verifikasi</Button>}<Button size="sm" variant="ghost" onClick={() => setDeleting(row)} aria-label="Hapus"><Trash2 size={14} className="text-red-600" /></Button></div> },
      ]} />
    </Card>
    {optionsQuery.data && <PerangkatDialog open={editorOpen} onClose={() => { setEditorOpen(false); setEditId(0) }} options={optionsQuery.data} record={editId > 0 ? detailQuery.data : null} canManage={canManage} guruId={guruId} />}
    <PerangkatDetailDialog open={detailId > 0} onClose={() => setDetailId(0)} id={detailId} />
    <VerifyDialog open={verifyId > 0} onClose={() => setVerifyId(0)} id={verifyId} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting.id)} title="Hapus Perangkat Ajar?" description="Data perangkat ajar dan berkas pendamping akan dihapus." loading={remove.isPending} />
  </div>
}
