import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Pencil, Plus, Trash2 } from 'lucide-react'
import { apiFetch, ApiError } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Badge, Button, Card, CardHeader } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { StatusBadge } from '../keuangan/KeuanganShared'
import { FinanceDataTable } from '../keuangan/FinanceDataTable'
import { RkasDialog } from './InstitusiDialogs'
import type { InstitutionOverview, RkasItem } from './types'

export default function RkasTab({ data, year, canInput, onChanged }: { data: InstitutionOverview; year: number; canInput: boolean; onChanged: () => void }) {
  const qc = useQueryClient(); const { toast } = useToast(); const [record, setRecord] = useState<RkasItem | null>(null); const [open, setOpen] = useState(false); const [removeId, setRemoveId] = useState<number | null>(null)
  const refresh = () => { qc.invalidateQueries({ queryKey: ['keuangan-institusi-overview'] }); onChanged() }
  const save = useMutation({ mutationFn: (body: Record<string, unknown>) => apiFetch('/keuangan/institusi/rkas/save', { method: 'POST', body }), onSuccess: () => { setOpen(false); refresh(); toast('RKAS disimpan.', 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'RKAS gagal disimpan.', 'error') })
  const remove = useMutation({ mutationFn: () => apiFetch('/keuangan/institusi/rkas/delete', { method: 'POST', body: { id: removeId } }), onSuccess: () => { setRemoveId(null); refresh(); toast('RKAS dihapus.', 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'RKAS gagal dihapus.', 'error') })
  const columns = [
    { key: 'standar', header: 'Standar / Rekening', render: (row: RkasItem) => <>{row.standar_snp}<div className="font-mono text-xs text-[var(--muted)]">{row.kode_rekening}</div></> },
    { key: 'kegiatan', header: 'Kegiatan', render: (row: RkasItem) => row.uraian_kegiatan },
    { key: 'sumber', header: 'Sumber', render: (row: RkasItem) => row.sumber_dana },
    { key: 'pagu', header: 'Pagu', render: (row: RkasItem) => <strong>{formatRupiah(row.pagu_anggaran)}</strong> },
    { key: 'realisasi', header: 'Realisasi', render: (row: RkasItem) => formatRupiah(row.realisasi) },
    { key: 'serapan', header: 'Serapan', render: (row: RkasItem) => { const pct = row.pagu_anggaran > 0 ? Math.min(100, Math.round(row.realisasi / row.pagu_anggaran * 100)) : 0; return <div className="flex items-center gap-2"><div className="h-1.5 w-16 rounded bg-black/10"><div className="h-full rounded bg-teal-nos" style={{ width: pct + '%' }} /></div>{pct}%</div> } },
    { key: 'status', header: 'Status', render: (row: RkasItem) => <StatusBadge status={row.status} /> },
    { key: 'aksi', header: 'Aksi', render: (row: RkasItem) => canInput && <div className="flex gap-1"><Button size="sm" variant="outline" onClick={() => { setRecord(row); setOpen(true) }}><Pencil size={12} /></Button><Button size="sm" variant="danger" onClick={() => setRemoveId(row.id)}><Trash2 size={12} /></Button></div> },
  ]
  return <Card><CardHeader className="flex flex-wrap items-center gap-2"><span>RKAS — Rencana Kerja &amp; Anggaran Sekolah</span>{data.coa && <Badge tone="info">{data.coa.mode.toUpperCase()}</Badge>}{canInput && <Button size="sm" className="ml-auto" onClick={() => { setRecord(null); setOpen(true) }}><Plus size={13} /> Tambah RKAS</Button>}</CardHeader><FinanceDataTable columns={columns} rows={data.rkas} getRowKey={(row) => row.id} emptyTitle="Belum ada pos anggaran RKAS" /><RkasDialog open={open} onClose={() => setOpen(false)} record={record} year={year} coa={data.coa} onSubmit={(body) => save.mutate(body)} pending={save.isPending} /><ConfirmDialog open={removeId !== null} onClose={() => setRemoveId(null)} onConfirm={() => remove.mutate()} title="Hapus Pos RKAS" description="RKAS yang sudah memiliki transaksi BKU tidak dapat dihapus." confirmLabel="Hapus RKAS" loading={remove.isPending} /></Card>
}
