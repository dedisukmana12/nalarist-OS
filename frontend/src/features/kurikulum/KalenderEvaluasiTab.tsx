import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarDays, ClipboardCheck, FilePenLine, Plus, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { EvaluasiDialog, KalenderDialog } from './KalenderEvaluasiDialogs'
import { QueryError, formatDate } from './KurikulumShared'
import type { EvaluasiItem, KalenderItem } from './types'

export default function KalenderEvaluasiTab({ canManage }: { canManage: boolean }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const kalender = useQuery({ queryKey: ['kurikulum-kalender'], queryFn: async () => (await apiFetch<{ items: KalenderItem[] }>('/kurikulum/kalender')).data })
  const evaluasi = useQuery({ queryKey: ['kurikulum-evaluasi'], queryFn: async () => (await apiFetch<{ items: EvaluasiItem[] }>('/kurikulum/evaluasi')).data })
  const [kalOpen, setKalOpen] = useState(false); const [editingKal, setEditingKal] = useState<KalenderItem | null>(null)
  const [evalOpen, setEvalOpen] = useState(false); const [editingEval, setEditingEval] = useState<EvaluasiItem | null>(null)
  const [deletingKal, setDeletingKal] = useState<KalenderItem | null>(null); const [deletingEval, setDeletingEval] = useState<EvaluasiItem | null>(null)
  const deleteKal = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/kalender/delete', { method: 'POST', body: { id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-kalender'] }); setDeletingKal(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const deleteEval = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/evaluasi/delete', { method: 'POST', body: { id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-evaluasi'] }); setDeletingEval(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <div className="space-y-4"><QueryError error={kalender.error} /><QueryError error={evaluasi.error} />
    <Card><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><CalendarDays size={16} /> Kalender Pendidikan</span>{canManage && <Button size="sm" onClick={() => { setEditingKal(null); setKalOpen(true) }}><Plus size={13} /> Agenda</Button>}</CardHeader><DataTable<KalenderItem> rows={kalender.data?.items ?? []} getRowKey={(row) => row.id} loading={kalender.isLoading} emptyTitle="Belum ada agenda" columns={[
      { key: 'tanggal', header: 'Tanggal', render: (row) => `${formatDate(row.tanggal_mulai)}${row.tanggal_selesai ? ' – ' + formatDate(row.tanggal_selesai) : ''}` }, { key: 'semester', header: 'Smt', render: (row) => row.semester }, { key: 'kategori', header: 'Kategori', render: (row) => <Badge tone="info">{row.kategori.replace(/_/g, ' ')}</Badge> }, { key: 'uraian', header: 'Uraian', render: (row) => row.uraian }, ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: KalenderItem) => <div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => { setEditingKal(row); setKalOpen(true) }}><FilePenLine size={13} /></Button><Button size="sm" variant="ghost" onClick={() => setDeletingKal(row)}><Trash2 size={13} className="text-red-600" /></Button></div> }] : []),
    ]} /></Card>
    <Card><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><ClipboardCheck size={16} /> Evaluasi Kurikulum</span>{canManage && <Button size="sm" onClick={() => { setEditingEval(null); setEvalOpen(true) }}><Plus size={13} /> Evaluasi</Button>}</CardHeader><DataTable<EvaluasiItem> rows={evaluasi.data?.items ?? []} getRowKey={(row) => row.id} loading={evaluasi.isLoading} emptyTitle="Belum ada evaluasi" columns={[
      { key: 'tanggal', header: 'Tanggal', render: (row) => formatDate(row.tanggal_rapat) }, { key: 'komponen', header: 'Komponen', render: (row) => row.komponen_terdampak }, { key: 'tindakan', header: 'Keputusan', render: (row) => <Badge tone="warning">{row.jenis_tindakan}</Badge> }, { key: 'uraian', header: 'Uraian', render: (row) => <span className="text-xs">{row.uraian_evaluasi}</span> }, { key: 'lanjut', header: 'Tindak Lanjut', render: (row) => row.tindak_lanjut || '-' }, ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: EvaluasiItem) => <div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => { setEditingEval(row); setEvalOpen(true) }}><FilePenLine size={13} /></Button><Button size="sm" variant="ghost" onClick={() => setDeletingEval(row)}><Trash2 size={13} className="text-red-600" /></Button></div> }] : []),
    ]} /></Card>
    <KalenderDialog open={kalOpen} onClose={() => { setKalOpen(false); setEditingKal(null) }} record={editingKal} /><EvaluasiDialog open={evalOpen} onClose={() => { setEvalOpen(false); setEditingEval(null) }} record={editingEval} />
    <ConfirmDialog open={Boolean(deletingKal)} onClose={() => setDeletingKal(null)} onConfirm={() => deletingKal && deleteKal.mutate(deletingKal.id)} title="Hapus Agenda?" loading={deleteKal.isPending} /><ConfirmDialog open={Boolean(deletingEval)} onClose={() => setDeletingEval(null)} onConfirm={() => deletingEval && deleteEval.mutate(deletingEval.id)} title="Hapus Evaluasi?" loading={deleteEval.isPending} />
  </div>
}
