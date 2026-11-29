import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ClipboardList, FilePenLine, Plus, Printer, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { ProkerDialog } from './ProkerDialog'
import { QueryError } from './KurikulumShared'
import type { ProkerItem } from './types'

export default function ProkerTab() {
  const qc = useQueryClient(); const { toast } = useToast(); const [open, setOpen] = useState(false); const [editing, setEditing] = useState<ProkerItem | null>(null); const [deleting, setDeleting] = useState<ProkerItem | null>(null)
  const query = useQuery({ queryKey: ['kurikulum-proker'], queryFn: async () => (await apiFetch<{ items: ProkerItem[]; stats: Record<string, number> }>('/kurikulum/proker')).data })
  const remove = useMutation({ mutationFn: (id: number) => apiFetch('/kurikulum/proker/delete', { method: 'POST', body: { id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['kurikulum-proker'] }); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <div className="space-y-4" id="kurikulum-print"><QueryError error={query.error} /><Card><CardHeader className="flex flex-wrap items-center justify-between gap-3"><span className="flex items-center gap-2"><ClipboardList size={16} /> Program Kerja Kurikulum</span><div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => window.print()}><Printer size={13} /> Cetak</Button><Button size="sm" onClick={() => { setEditing(null); setOpen(true) }}><Plus size={13} /> Program</Button></div></CardHeader><div className="grid gap-3 border-b border-[var(--border)] p-3 sm:grid-cols-4">{[['Total', query.data?.stats.total], ['Selesai', query.data?.stats.selesai], ['Berjalan', query.data?.stats.berjalan], ['Rata-rata', `${query.data?.stats.avg_persen ?? 0}%`]].map(([label, value]) => <div key={label} className="rounded-lg bg-black/[0.03] p-3 text-xs dark:bg-white/[0.03]"><div className="text-[var(--muted)]">{label}</div><strong className="text-xl">{value ?? 0}</strong></div>)}</div><DataTable<ProkerItem> rows={query.data?.items ?? []} getRowKey={(row) => row.id} loading={query.isLoading} emptyTitle="Belum ada program kerja" columns={[
    { key: 'program', header: 'Program', render: (row) => <div><strong>{row.nama_program}</strong><div className="text-xs text-[var(--muted)]">{row.bidang} • {row.siklus}</div></div> }, { key: 'tujuan', header: 'Tujuan / Indikator', render: (row) => <div className="max-w-md text-xs">{row.tujuan || '-'}<div className="text-[var(--muted)]">{row.indikator_mutu || ''}</div></div> }, { key: 'target', header: 'Target / PIC', render: (row) => `${row.target_waktu || '-'} • ${row.pic_nama || '-'}` }, { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'selesai' ? 'success' : row.status === 'tertunda' ? 'danger' : 'warning'}>{row.status}</Badge> }, { key: 'realisasi', header: 'Realisasi', render: (row) => `${row.realisasi_persen}%` }, { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex gap-1"><Button size="sm" variant="ghost" onClick={() => { setEditing(row); setOpen(true) }}><FilePenLine size={13} /></Button><Button size="sm" variant="ghost" onClick={() => setDeleting(row)}><Trash2 size={13} className="text-red-600" /></Button></div> },
  ]} /></Card><ProkerDialog open={open} onClose={() => { setOpen(false); setEditing(null) }} record={editing} /><ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting.id)} title="Hapus Program Kerja?" loading={remove.isPending} /></div>
}
