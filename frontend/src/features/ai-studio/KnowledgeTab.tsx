import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { z } from 'zod'
import { Search, Upload, Trash2, Power } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Select, Textarea } from '../../components/ui/ui'
import { DataTable, type DataTableColumn } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { KnowledgeDocSchema, type AiKnowledgeChunk, type AiKnowledgeDoc, type KnowledgeDocForm } from './types'

const SearchSchema = z.object({ q: z.string().min(3, 'Minimal 3 karakter'), scope: z.enum(['umum', 'dinas', 'kemenag']) })

export default function KnowledgeTab({ canManage }: { canManage: boolean }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [search, setSearch] = useState<{ q: string; scope: string } | null>(null)
  const [uploadOpen, setUploadOpen] = useState(false)
  const [file, setFile] = useState<File | null>(null)
  const [deleting, setDeleting] = useState<AiKnowledgeDoc | null>(null)
  const searchForm = useForm<z.infer<typeof SearchSchema>>({ resolver: zodResolver(SearchSchema), defaultValues: { q: '', scope: 'umum' } })
  const docForm = useForm<KnowledgeDocForm>({ resolver: zodResolver(KnowledgeDocSchema), defaultValues: { doc_code: '', title: '', scope: 'umum', category: 'regulasi', tags: '', content: '' } })
  const docsQuery = useQuery({ queryKey: ['ai-knowledge-docs'], queryFn: async () => (await apiFetch<{ docs: AiKnowledgeDoc[] }>('/ai/knowledge/docs')).data, enabled: canManage })
  const searchQuery = useQuery({ queryKey: ['ai-knowledge-search', search], queryFn: async () => (await apiFetch<{ chunks: AiKnowledgeChunk[]; sources: AiKnowledgeDoc[] }>(`/ai/knowledge/search?q=${encodeURIComponent(search?.q ?? '')}&scope=${search?.scope ?? 'umum'}&limit=6`)).data, enabled: Boolean(search) })
  const saveMutation = useMutation({
    mutationFn: async () => {
      const data = new FormData()
      const values = docForm.getValues()
      Object.entries(values).forEach(([key, value]) => data.append(key, String(value ?? '')))
      if (file) data.append('kba_file', file)
      return apiUpload('/ai/knowledge/docs/save', data)
    },
    onSuccess: () => { toast('Dokumen KBA berhasil diindeks.', 'success'); setUploadOpen(false); setFile(null); docForm.reset(); void qc.invalidateQueries({ queryKey: ['ai-knowledge-docs'] }) },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const toggleMutation = useMutation({
    mutationFn: (doc: AiKnowledgeDoc) => apiFetch('/ai/knowledge/docs/toggle', { method: 'POST', body: { id: doc.id, is_active: doc.is_active ? 0 : 1 } }),
    onSuccess: () => { toast('Status dokumen diperbarui.', 'success'); void qc.invalidateQueries({ queryKey: ['ai-knowledge-docs'] }) },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const deleteMutation = useMutation({
    mutationFn: (id: number) => apiFetch('/ai/knowledge/docs/delete', { method: 'POST', body: { id } }),
    onSuccess: () => { toast('Dokumen KBA dihapus.', 'success'); setDeleting(null); void qc.invalidateQueries({ queryKey: ['ai-knowledge-docs'] }) },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const columns: DataTableColumn<AiKnowledgeDoc>[] = [
    { key: 'title', header: 'Dokumen', render: (doc) => <div><div className="font-bold">{doc.title}</div><div className="text-xs text-[var(--muted)]">{doc.doc_code} • {doc.format.toUpperCase()}</div></div> },
    { key: 'scope', header: 'Scope', render: (doc) => <Badge tone="neutral">{doc.scope}</Badge> },
    { key: 'chunks', header: 'Chunk', render: (doc) => doc.chunk_count },
    { key: 'status', header: 'Status', render: (doc) => <Badge tone={doc.is_active ? 'success' : 'warning'}>{doc.is_active ? 'Aktif' : 'Nonaktif'}</Badge> },
    { key: 'aksi', header: 'Aksi', headerClassName: 'text-right', render: (doc) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => toggleMutation.mutate(doc)}><Power size={13} /></Button><Button size="sm" variant="outline" onClick={() => setDeleting(doc)}><Trash2 size={13} className="text-red-500" /></Button></div> },
  ]
  return (
    <div className="space-y-5">
      <Card><CardHeader>Pencarian Potongan Regulasi (RAG)</CardHeader><form className="flex flex-wrap items-end gap-3 p-4" onSubmit={searchForm.handleSubmit((values) => setSearch(values))}><div className="min-w-[240px] flex-1"><label className="mb-1 block text-xs font-semibold">Kata kunci</label><Input {...searchForm.register('q')} placeholder="Contoh: 8 dimensi profil lulusan" /></div><div><label className="mb-1 block text-xs font-semibold">Scope</label><Select {...searchForm.register('scope')}><option value="umum">Umum</option><option value="dinas">Dinas</option><option value="kemenag">Kemenag</option></Select></div><Button type="submit"><Search size={14} /> Cari</Button></form></Card>
      {searchQuery.data && <div className="grid gap-3">{searchQuery.data.chunks.map((chunk) => <Card key={chunk.id} className="p-4"><div className="mb-1 flex flex-wrap items-center gap-2"><Badge tone="info">{chunk.doc_code}</Badge><span className="text-sm font-bold">{chunk.chunk_title}</span><Badge tone="neutral">Skor {chunk.score.toFixed(2)}</Badge></div><p className="whitespace-pre-wrap text-sm text-[var(--muted)]">{chunk.content}</p></Card>)}</div>}
      {canManage && <Card><CardHeader className="flex items-center justify-between"><span>Knowledge Base Sekolah</span><Button size="sm" onClick={() => setUploadOpen(true)}><Upload size={13} /> Unggah Dokumen</Button></CardHeader><DataTable columns={columns} rows={docsQuery.data?.docs ?? []} getRowKey={(doc) => doc.id} loading={docsQuery.isLoading} emptyTitle="Belum ada dokumen KBA" emptyDescription="Unggah DOCX/TXT/MD/JSON/YAML untuk diindeks." /></Card>}
      <Dialog open={uploadOpen} onClose={() => setUploadOpen(false)} title="Unggah Dokumen KBA">
        <form className="space-y-3" onSubmit={docForm.handleSubmit(() => saveMutation.mutate())}>
          <div className="grid gap-3 sm:grid-cols-2"><div><label className="mb-1 block text-xs font-semibold">Kode</label><Input {...docForm.register('doc_code')} /></div><div><label className="mb-1 block text-xs font-semibold">Judul</label><Input {...docForm.register('title')} /></div><div><label className="mb-1 block text-xs font-semibold">Scope</label><Select {...docForm.register('scope')}><option value="umum">Umum</option><option value="dinas">Dinas</option><option value="kemenag">Kemenag</option></Select></div><div><label className="mb-1 block text-xs font-semibold">Kategori</label><Input {...docForm.register('category')} /></div></div>
          <div><label className="mb-1 block text-xs font-semibold">Tags</label><Input {...docForm.register('tags')} /></div>
          <div><label className="mb-1 block text-xs font-semibold">File (DOCX/TXT/MD/JSON/YAML)</label><Input type="file" onChange={(event) => setFile(event.target.files?.[0] ?? null)} /></div>
          <div><label className="mb-1 block text-xs font-semibold">Atau isi teks</label><Textarea {...docForm.register('content')} rows={5} /></div>
          <div className="flex justify-end gap-2"><Button type="button" variant="outline" onClick={() => setUploadOpen(false)}>Batal</Button><Button type="submit" disabled={saveMutation.isPending || (!file && !docForm.watch('content'))}>Indeks Dokumen</Button></div>
        </form>
      </Dialog>
      <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && deleteMutation.mutate(deleting.id)} title="Hapus dokumen KBA?" description={`Dokumen “${deleting?.title ?? ''}” dan seluruh chunk-nya akan dihapus.`} confirmLabel="Hapus Dokumen" loading={deleteMutation.isPending} />
    </div>
  )
}
