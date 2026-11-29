import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { FilePenLine, NotebookPen, Plus, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { NoteDialog } from './NoteDialogs'
import { FormField, QueryError, formatDate, selectClass } from './ElearningShared'
import type { ElearningOverview, NoteRow } from './types'

export default function NotesTab({ options }: { options: ElearningOverview }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [type, setType] = useState<'mapel' | 'wali'>('mapel')
  const [classId, setClassId] = useState(0)
  const [mapelId, setMapelId] = useState(0)
  const [editorOpen, setEditorOpen] = useState(false)
  const [editing, setEditing] = useState<NoteRow | null>(null)
  const [deleting, setDeleting] = useState<NoteRow | null>(null)
  const params = new URLSearchParams({ type, id_kelas: String(classId), id_mapel: type === 'mapel' ? String(mapelId) : '' })
  const query = useQuery({ queryKey: ['elearning-notes', type, classId, mapelId], queryFn: async () => (await apiFetch<{ items: NoteRow[] }>(`/elearning/notes?${params.toString()}`)).data })
  const remove = useMutation({
    mutationFn: (row: NoteRow) => apiFetch('/elearning/notes/delete', { method: 'POST', body: { id_catatan: row.id_catatan, type: row.id_mapel ? 'mapel' : 'wali' } }),
    onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['elearning-notes'] }); setDeleting(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const openEditor = (row: NoteRow | null = null) => { setEditing(row); setEditorOpen(true) }
  return <div className="space-y-4">
    <QueryError error={query.error} />
    <Card>
      <CardHeader className="flex flex-wrap items-center justify-between gap-3"><span className="flex items-center gap-2"><NotebookPen size={16} /> Catatan Guru / Mapel &amp; Wali Kelas</span><Button size="sm" onClick={() => openEditor()}><Plus size={13} /> Tambah Catatan</Button></CardHeader>
      <div className="grid gap-3 border-b border-[var(--border)] p-3 sm:grid-cols-3">
        <FormField label="Jenis"><select value={type} onChange={(event) => { setType(event.target.value as 'mapel' | 'wali'); setEditing(null) }} className={selectClass}><option value="mapel">Guru / Mapel</option><option value="wali">Wali Kelas</option></select></FormField>
        <FormField label="Kelas"><select value={classId} onChange={(event) => setClassId(Number(event.target.value))} className={selectClass}><option value={0}>Semua kelas</option>{options.classes.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField>
        {type === 'mapel' && <FormField label="Mapel"><select value={mapelId} onChange={(event) => setMapelId(Number(event.target.value))} className={selectClass}><option value={0}>Semua mapel</option>{options.mapels.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField>}
      </div>
      <DataTable<NoteRow> rows={query.data?.items ?? []} getRowKey={(row) => `${row.id_mapel ? 'mapel' : 'wali'}-${row.id_catatan}`} loading={query.isLoading} emptyTitle="Belum ada catatan" columns={[
        { key: 'tanggal', header: 'Tanggal', render: (row) => formatDate(row.tgl) },
        { key: 'siswa', header: 'Siswa', render: (row) => <div><strong>{row.nama_siswa || 'Catatan kelas'}</strong><div className="text-xs text-[var(--muted)]">{row.nis || row.nama_kelas}</div></div> },
        { key: 'mapel', header: 'Mapel / Wali', render: (row) => row.id_mapel ? row.nama_mapel : <Badge tone="info">Wali {row.nama_kelas}</Badge> },
        { key: 'kategori', header: 'Kategori', render: (row) => <Badge tone={row.type === 2 ? 'warning' : 'success'}>{row.type === 2 ? 'Perlu perhatian' : 'Perkembangan'}</Badge> },
        { key: 'catatan', header: 'Catatan', render: (row) => <span className="text-xs">{row.text.replace(/<[^>]+>/g, ' ')}</span> },
        { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => openEditor(row)} aria-label="Edit catatan"><FilePenLine size={14} /></Button><Button size="sm" variant="ghost" onClick={() => setDeleting(row)} aria-label="Hapus catatan"><Trash2 size={14} className="text-red-600" /></Button></div> },
      ]} />
    </Card>
    <NoteDialog open={editorOpen} onClose={() => { setEditorOpen(false); setEditing(null) }} options={options} record={editing} initialType={type} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Catatan?" description="Catatan siswa akan dihapus permanen." loading={remove.isPending} />
  </div>
}
