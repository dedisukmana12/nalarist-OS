import { useEffect, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BookOpenCheck, Download, FilePenLine, Plus, RefreshCw, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { BabDialog, DiscoveryDialog, MetaDialog } from './DokumenDialogs'
import { FormField, QueryError, download, selectClass, textFromHtml } from './KurikulumShared'
import { sanitizeHtml } from '../../lib/sanitize'
import type { BabNarasi, DokumenData } from './types'

export default function DokumenTab({ canManage }: { canManage: boolean }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const query = useQuery({ queryKey: ['kurikulum-dokumen'], queryFn: async () => (await apiFetch<DokumenData>('/kurikulum/dokumen')).data })
  const [metaOpen, setMetaOpen] = useState(false); const [discoveryOpen, setDiscoveryOpen] = useState(false)
  const [babOpen, setBabOpen] = useState(false); const [editingBab, setEditingBab] = useState<BabNarasi | null>(null)
  const [viewingBab, setViewingBab] = useState<BabNarasi | null>(null); const [deletingBab, setDeletingBab] = useState<BabNarasi | null>(null)
  const [rolloverOpen, setRolloverOpen] = useState(false); const [sourceId, setSourceId] = useState(0)
  const [status, setStatus] = useState<'draft' | 'reviu' | 'disahkan'>('draft'); const [reviewNote, setReviewNote] = useState('')
  const invalidate = () => { qc.invalidateQueries({ queryKey: ['kurikulum-dokumen'] }); qc.invalidateQueries({ queryKey: ['kurikulum-overview'] }) }
  const refresh = useMutation({ mutationFn: () => apiFetch('/kurikulum/dokumen/refresh-stats', { method: 'POST', body: { refresh: 1 } }), onSuccess: (response) => { invalidate(); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const rollover = useMutation({ mutationFn: () => apiFetch('/kurikulum/dokumen/rollover', { method: 'POST', body: { source_dokumen_id: sourceId } }), onSuccess: (response) => { invalidate(); setRolloverOpen(false); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const saveStatus = useMutation({ mutationFn: () => apiFetch('/kurikulum/dokumen/status', { method: 'POST', body: { status, catatan_reviu: reviewNote } }), onSuccess: (response) => { invalidate(); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const removeBab = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/bab/delete', { method: 'POST', body: { id } }), onSuccess: (response) => { invalidate(); setDeletingBab(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const data = query.data
  useEffect(() => { if (data) { setStatus(data.dokumen.status); setReviewNote(data.dokumen.catatan_reviu || '') } }, [data])
  const openBab = (row: BabNarasi | null = null) => { setEditingBab(row); setBabOpen(true) }
  return <div className="space-y-4">
    <QueryError error={query.error} />
    {data && <>
      <Card><CardHeader className="flex flex-wrap items-center justify-between gap-3"><span className="flex items-center gap-2"><BookOpenCheck size={16} /> {data.dokumen.judul}</span><div className="flex flex-wrap gap-2"><Button size="sm" variant="outline" onClick={() => download('/kurikulum/export-docx')}><Download size={13} /> Ekspor DOCX</Button>{canManage && <><Button size="sm" variant="outline" onClick={() => setMetaOpen(true)}>Metadata</Button><Button size="sm" variant="outline" onClick={() => setDiscoveryOpen(true)}>Discovery</Button><Button size="sm" variant="outline" disabled={refresh.isPending} onClick={() => refresh.mutate()}><RefreshCw size={13} /> Refresh Stats</Button><Button size="sm" variant="outline" onClick={() => setRolloverOpen(true)}>Rollover</Button></>}</div></CardHeader>
        <div className="grid gap-4 p-4 lg:grid-cols-2"><div className="space-y-2 text-sm"><div className="flex flex-wrap gap-2"><Badge tone="info">{data.dokumen.mode_naungan.toUpperCase()}</Badge><Badge tone={data.dokumen.status === 'disahkan' ? 'success' : 'warning'}>{data.dokumen.status}</Badge><span className="text-xs text-[var(--muted)]">Jenjang {data.dokumen.jenjang_label}</span></div><p><strong>Nomor SK:</strong> {data.dokumen.nomor_sk || '-'}</p><p><strong>Kepala:</strong> {data.dokumen.nama_kepala || '-'} • {data.dokumen.nip_kepala || '-'}</p><p><strong>Pengesah:</strong> {data.dokumen.nama_pengesah || data.dokumen.jabatan_pengesah || '-'}</p></div>
          <div className="rounded-lg border border-[var(--border)] p-3"><div className="mb-2 text-xs font-bold text-[var(--muted)]">DISCOVERY KONTEKS</div><div className="max-h-40 space-y-1 overflow-auto text-xs">{Object.entries(data.discovery).filter(([, value]) => value).map(([key, value]) => <p key={key}><strong>{key.replace(/_/g, ' ')}:</strong> {value}</p>)}{!Object.values(data.discovery).some(Boolean) && <p className="text-[var(--muted)]">Belum ada poin discovery.</p>}</div></div>
        </div>
        {canManage && <div className="grid gap-3 border-t border-[var(--border)] p-4 sm:grid-cols-[180px_1fr_auto]"><FormField label="Workflow Dokumen"><select value={status} onChange={(event) => setStatus(event.target.value as typeof status)} className={selectClass}><option value="draft">Draf</option><option value="reviu">Reviu</option><option value="disahkan">Disahkan</option></select></FormField><FormField label="Catatan Reviu"><Input value={reviewNote} onChange={(event) => setReviewNote(event.target.value)} /></FormField><div className="flex items-end"><Button disabled={saveStatus.isPending} onClick={() => saveStatus.mutate()}>Simpan Status</Button></div></div>}
      </Card>
      <Card><CardHeader className="flex items-center justify-between"><span>Editor Bab Narasi</span>{canManage && <Button size="sm" onClick={() => openBab()}><Plus size={13} /> Tambah Sub-bab</Button>}</CardHeader><div className="divide-y divide-[var(--border)]">{data.babs.map((bab) => <div key={bab.id} className="flex flex-wrap items-center justify-between gap-3 p-3.5"><div className="min-w-0"><div className="text-sm font-bold">{bab.kode_subbab} — {bab.judul_subbab}</div><div className="mt-1 max-w-3xl truncate text-xs text-[var(--muted)]">{textFromHtml(bab.konten_html) || 'Belum ditulis'}</div></div><div className="flex items-center gap-2"><Badge tone={bab.sumber_penulisan === 'kosong' ? 'neutral' : bab.sumber_penulisan === 'ai_assisted' ? 'info' : 'success'}>{bab.sumber_penulisan}</Badge><Button size="sm" variant="outline" onClick={() => setViewingBab(bab)}>Lihat</Button>{canManage && <><Button size="sm" variant="ghost" onClick={() => openBab(bab)} aria-label="Edit bab"><FilePenLine size={14} /></Button><Button size="sm" variant="ghost" onClick={() => setDeletingBab(bab)} aria-label="Hapus bab"><Trash2 size={14} className="text-red-600" /></Button></>}</div></div>)}</div></Card>
      <MetaDialog open={metaOpen} onClose={() => setMetaOpen(false)} data={data} /><DiscoveryDialog open={discoveryOpen} onClose={() => setDiscoveryOpen(false)} data={data} /><BabDialog open={babOpen} onClose={() => { setBabOpen(false); setEditingBab(null) }} record={editingBab} />
      <Dialog open={Boolean(viewingBab)} onClose={() => setViewingBab(null)} wide title={viewingBab ? `${viewingBab.kode_subbab} — ${viewingBab.judul_subbab}` : 'Narasi'}><div className="prose max-w-none text-sm" dangerouslySetInnerHTML={{ __html: sanitizeHtml(viewingBab?.konten_html || '<p>Belum ada narasi.</p>') }} /></Dialog>
      <ConfirmDialog open={Boolean(deletingBab)} onClose={() => setDeletingBab(null)} onConfirm={() => deletingBab && removeBab.mutate(deletingBab.id)} title="Hapus Sub-bab?" description="Narasi sub-bab akan dihapus dari dokumen." loading={removeBab.isPending} />
      <Dialog open={rolloverOpen} onClose={() => setRolloverOpen(false)} title="Rollover Dokumen Kurikulum"><div className="space-y-3"><p className="text-sm text-[var(--muted)]">Salin discovery, narasi, struktur JP, dan kokurikuler dari dokumen tahun sebelumnya.</p><FormField label="Dokumen Sumber"><select value={sourceId} onChange={(event) => setSourceId(Number(event.target.value))} className={selectClass}><option value={0}>Pilih dokumen</option>{data.other_docs.map((doc) => <option key={doc.id} value={doc.id}>{doc.tahun} • {doc.judul_dokumen}</option>)}</select></FormField><div className="flex justify-end"><Button disabled={!sourceId || rollover.isPending} onClick={() => rollover.mutate()}>Jalankan Rollover</Button></div></div></Dialog>
    </>}
  </div>
}
