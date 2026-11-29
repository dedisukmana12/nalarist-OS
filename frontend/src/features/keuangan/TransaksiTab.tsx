import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Eye, Printer, Search, Trash2 } from 'lucide-react'
import { apiFetch, ApiError } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Button, Card, CardHeader, Input, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { FormField, QueryState, StatusBadge, formatDate, inputClass } from './KeuanganShared'
import { FinanceDataTable } from './FinanceDataTable'
import ReceiptDialog from './ReceiptDialog'
import type { FinanceTransaction } from './types'

export default function TransaksiTab() {
  const qc = useQueryClient(); const { toast } = useToast(); const [status, setStatus] = useState(''); const [search, setSearch] = useState('')
  const [receiptId, setReceiptId] = useState<number | null>(null); const [target, setTarget] = useState<FinanceTransaction | null>(null); const [reason, setReason] = useState('')
  const query = useQuery({ queryKey: ['keuangan-transaksi', status, search], queryFn: async () => (await apiFetch<{ items: FinanceTransaction[] }>('/keuangan/transaksi?status=' + status + '&q=' + encodeURIComponent(search))).data })
  const voidMut = useMutation({ mutationFn: () => apiFetch('/keuangan/transaksi/void', { method: 'POST', body: { id: target?.id, reason } }), onSuccess: (res) => { qc.invalidateQueries({ queryKey: ['keuangan-transaksi'] }); qc.invalidateQueries({ queryKey: ['keuangan-overview'] }); qc.invalidateQueries({ queryKey: ['keuangan-pending'] }); setTarget(null); setReason(''); toast(res.message, 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'Void gagal diproses.', 'error') })
  const columns = [
    { key: 'kwitansi', header: 'Kwitansi', render: (tx: FinanceTransaction) => <span className="font-mono text-xs">{tx.no_kwitansi}</span> },
    { key: 'siswa', header: 'Siswa', render: (tx: FinanceTransaction) => <><div className="font-semibold">{tx.nama_siswa}</div><div className="text-xs text-[var(--muted)]">{tx.nis}</div></> },
    { key: 'item', header: 'Item', render: (tx: FinanceTransaction) => <>{tx.nama_item}<div className="text-xs text-[var(--muted)]">{tx.nama_metode}</div></> },
    { key: 'tanggal', header: 'Tanggal', render: (tx: FinanceTransaction) => <span className="text-xs">{formatDate(tx.tanggal_bayar)}</span> },
    { key: 'nominal', header: 'Nominal', render: (tx: FinanceTransaction) => <strong>{formatRupiah(tx.nominal_diterapkan)}</strong> },
    { key: 'status', header: 'Status', render: (tx: FinanceTransaction) => <StatusBadge status={tx.status} /> },
    { key: 'aksi', header: 'Aksi', render: (tx: FinanceTransaction) => <div className="flex gap-1"><Button size="sm" variant="outline" onClick={() => setReceiptId(tx.id)}><Printer size={12} /> Kwitansi</Button>{tx.status === 'sah' && <Button size="sm" variant="danger" onClick={() => { setTarget(tx); setReason('') }}><Trash2 size={12} /> Void</Button>}</div> },
  ]
  return <Card><CardHeader>Riwayat Transaksi &amp; Void</CardHeader><div className="flex flex-wrap gap-2 border-b border-[var(--border)] p-3"><div className="relative min-w-56 flex-1"><Search size={14} className="absolute left-3 top-2.5 text-[var(--muted)]" /><Input className="pl-8" placeholder="No kwitansi / siswa / NIS…" value={search} onChange={(e) => setSearch(e.target.value)} /></div><select className={inputClass + ' max-w-56'} value={status} onChange={(e) => setStatus(e.target.value)}><option value="">Semua status</option>{['sah', 'menunggu_verifikasi', 'ditolak', 'void'].map((value) => <option key={value} value={value}>{value.replace(/_/g, ' ')}</option>)}</select></div><QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} /><FinanceDataTable columns={columns} rows={query.data?.items ?? []} getRowKey={(row) => row.id} resetKey={status + search} loading={query.isLoading} emptyTitle="Tidak ada transaksi" />
    <ConfirmDialog open={target !== null} onClose={() => setTarget(null)} onConfirm={() => reason.trim() && voidMut.mutate()} title="Void Transaksi Sah" description="Transaksi tidak dihapus. Status, tagihan, dan saldo deposit akan dikoreksi secara atomik." confirmLabel="Void Transaksi" loading={voidMut.isPending}><FormField label="Alasan audit"><Textarea rows={3} value={reason} onChange={(e) => setReason(e.target.value)} required placeholder="Alasan pembatalan wajib diisi" /></FormField><div className="flex items-center gap-2 text-xs text-[var(--muted)]"><Eye size={13} />{target?.no_kwitansi} • {target?.nama_siswa}</div></ConfirmDialog><ReceiptDialog id={receiptId} onClose={() => setReceiptId(null)} />
  </Card>
}
