import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Download, FilePenLine, Plus, Trash2, UsersRound } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { MgmpDialog, SupervisiDialog } from './SupervisiMgmpDialogs'
import { QueryError, download, formatDate, textFromHtml } from './KurikulumShared'
import type { KurikulumOptions, MgmpLog, SupervisiItem } from './types'

export default function SupervisiMgmpTab({ canManage, guruId }: { canManage: boolean; guruId: number }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const options = useQuery({ queryKey: ['kurikulum-options'], queryFn: async () => (await apiFetch<KurikulumOptions>('/kurikulum/options')).data })
  const supervisi = useQuery({ queryKey: ['kurikulum-supervisi'], queryFn: async () => (await apiFetch<{ items: SupervisiItem[] }>('/kurikulum/supervisi')).data, enabled: canManage })
  const mgmp = useQuery({ queryKey: ['kurikulum-mgmp'], queryFn: async () => (await apiFetch<{ items: MgmpLog[] }>('/kurikulum/mgmp')).data })
  const [supOpen, setSupOpen] = useState(false); const [editingSup, setEditingSup] = useState<SupervisiItem | null>(null); const [deletingSup, setDeletingSup] = useState<SupervisiItem | null>(null)
  const [mgmpOpen, setMgmpOpen] = useState(false); const [editingMgmp, setEditingMgmp] = useState<MgmpLog | null>(null); const [deletingMgmp, setDeletingMgmp] = useState<MgmpLog | null>(null)
  const deleteSup = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/supervisi/delete', { method: 'POST', body: { id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-supervisi'] }); setDeletingSup(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const deleteMgmp = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/mgmp/delete', { method: 'POST', body: { id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-mgmp'] }); setDeletingMgmp(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <div className="space-y-4"><QueryError error={mgmp.error} /><QueryError error={supervisi.error} />
    {canManage && <Card><CardHeader className="flex items-center justify-between"><span>Supervisi Pembelajaran</span><Button size="sm" onClick={() => { setEditingSup(null); setSupOpen(true) }}><Plus size={13} /> Supervisi</Button></CardHeader><DataTable<SupervisiItem> rows={supervisi.data?.items ?? []} getRowKey={(row) => row.id} loading={supervisi.isLoading} emptyTitle="Belum ada supervisi" columns={[
      { key: 'guru', header: 'Guru / Mapel', render: (row) => `${row.nama_guru || '-'} • ${row.nama_mapel || '-'}` }, { key: 'tanggal', header: 'Tanggal', render: (row) => formatDate(row.tanggal) }, { key: 'tahap', header: 'Tahap', render: (row) => row.tahap.replace(/_/g, ' ') }, { key: 'nilai', header: 'Nilai', render: (row) => <div><strong>{row.nilai_akhir}</strong><div className="text-xs text-[var(--muted)]">{row.predikat || '-'}</div></div> }, { key: 'catatan', header: 'Pembinaan', render: (row) => textFromHtml(row.catatan_pembinaan) || '-' }, { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : 'warning'}>{row.status}</Badge> }, { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => { setEditingSup(row); setSupOpen(true) }}><FilePenLine size={13} /></Button><Button size="sm" variant="ghost" onClick={() => setDeletingSup(row)}><Trash2 size={13} className="text-red-600" /></Button></div> },
    ]} /></Card>}
    <Card><CardHeader className="flex flex-wrap items-center justify-between gap-3"><span className="flex items-center gap-2"><UsersRound size={16} /> Log MGMP / Kombel</span><Button size="sm" onClick={() => { setEditingMgmp(null); setMgmpOpen(true) }}><Plus size={13} /> Log Kegiatan</Button></CardHeader><DataTable<MgmpLog> rows={mgmp.data?.items ?? []} getRowKey={(row) => row.id} loading={mgmp.isLoading} emptyTitle="Belum ada log MGMP" columns={[
      { key: 'tanggal', header: 'Tanggal', render: (row) => formatDate(row.tanggal) }, { key: 'jenis', header: 'Jenis', render: (row) => row.jenis.replace(/_/g, ' ') }, { key: 'topik', header: 'Topik', render: (row) => <div><strong>{row.topik}</strong><div className="text-xs text-[var(--muted)]">{row.pemateri || '-'} • {row.jumlah_peserta} peserta</div></div> }, { key: 'notulen', header: 'Notulen', render: (row) => textFromHtml(row.notulen) || '-' }, { key: 'lanjut', header: 'Tindak Lanjut', render: (row) => textFromHtml(row.rencana_tindak_lanjut) || '-' }, { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => download(`/kurikulum/mgmp/export-docx?id=${row.id}`)} aria-label="Ekspor DOCX"><Download size={13} /></Button><Button size="sm" variant="ghost" onClick={() => { setEditingMgmp(row); setMgmpOpen(true) }}><FilePenLine size={13} /></Button><Button size="sm" variant="ghost" onClick={() => setDeletingMgmp(row)}><Trash2 size={13} className="text-red-600" /></Button></div> },
    ]} /></Card>
    {options.data && <><SupervisiDialog open={supOpen} onClose={() => { setSupOpen(false); setEditingSup(null) }} record={editingSup} gurus={options.data.gurus} mapels={options.data.mapels} /><MgmpDialog open={mgmpOpen} onClose={() => { setMgmpOpen(false); setEditingMgmp(null) }} record={editingMgmp} canManage={canManage} guruId={guruId} gurus={options.data.gurus} /></>}
    <ConfirmDialog open={Boolean(deletingSup)} onClose={() => setDeletingSup(null)} onConfirm={() => deletingSup && deleteSup.mutate(deletingSup.id)} title="Hapus Supervisi?" loading={deleteSup.isPending} /><ConfirmDialog open={Boolean(deletingMgmp)} onClose={() => setDeletingMgmp(null)} onConfirm={() => deletingMgmp && deleteMgmp.mutate(deletingMgmp.id)} title="Hapus Log MGMP?" loading={deleteMgmp.isPending} />
  </div>
}
