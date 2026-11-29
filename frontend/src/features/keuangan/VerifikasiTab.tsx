import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Check, Eye, RefreshCw, X } from 'lucide-react'
import { apiFetch, ApiError } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Button, Card, CardHeader, Dialog, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, QueryState, StatusBadge, formatDate } from './KeuanganShared'
import type { PendingVerification } from './types'

export default function VerifikasiTab() {
  const qc = useQueryClient(); const { toast } = useToast(); const [reject, setReject] = useState<PendingVerification | null>(null); const [reason, setReason] = useState('')
  const query = useQuery({ queryKey: ['keuangan-pending'], queryFn: async () => (await apiFetch<PendingVerification[]>('/keuangan/verifikasi/pending')).data })
  const decision = useMutation({
    mutationFn: (v: { id: number; approve: boolean; catatan?: string }) => apiFetch('/keuangan/verifikasi', { method: 'POST', body: v }),
    onSuccess: (res) => { qc.invalidateQueries({ queryKey: ['keuangan-pending'] }); qc.invalidateQueries({ queryKey: ['keuangan-overview'] }); qc.invalidateQueries({ queryKey: ['keuangan-transaksi'] }); setReject(null); setReason(''); toast(res.message, 'success') },
    onError: (error) => toast(error instanceof ApiError ? error.message : 'Verifikasi gagal diproses.', 'error'),
  })
  return <Card><CardHeader className="flex flex-wrap items-center gap-2"><span>Antrean Bukti Pembayaran Orang Tua</span><Button size="sm" variant="ghost" className="ml-auto" onClick={() => query.refetch()} disabled={query.isFetching}><RefreshCw size={13} /> Muat Ulang</Button></CardHeader><QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} /><div className="divide-y divide-[var(--border)]">{query.data?.map((tx) => <div key={tx.id} className="flex flex-wrap items-center gap-3 p-4"><div className="min-w-0 flex-1"><div className="font-bold">{tx.nama_siswa} <span className="text-xs font-normal text-[var(--muted)]">({tx.nama_kelas ?? '-'})</span></div><div className="text-xs text-[var(--muted)]">{tx.nama_item} {tx.periode_label ? '• ' + tx.periode_label : ''} • {tx.nama_metode} • {formatDate(tx.tanggal_bayar)}</div><div className="mt-1 text-[11px] text-[var(--muted)]">{tx.no_kwitansi}{tx.batch_ref ? ' • Batch ' + tx.batch_ref : ''}</div></div><div className="text-right"><div className="font-extrabold">{formatRupiah(tx.nominal_bayar)}</div><StatusBadge status={tx.status} /></div>{tx.bukti_file && <a href={'/api/v1/keuangan/bukti?transaksi_id=' + tx.id} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 rounded-lg border border-[var(--border)] px-2.5 py-1 text-xs font-semibold"><Eye size={13} /> Bukti</a>}<Button size="sm" variant="success" disabled={decision.isPending} onClick={() => decision.mutate({ id: tx.id, approve: true })}><Check size={13} /> Setujui</Button><Button size="sm" variant="danger" disabled={decision.isPending} onClick={() => { setReject(tx); setReason('') }}><X size={13} /> Tolak</Button></div>)}{query.data?.length === 0 && <div className="p-10 text-center text-sm text-[var(--muted)]">Tidak ada bukti pembayaran yang menunggu verifikasi.</div>}</div>
    <Dialog open={reject !== null} onClose={() => setReject(null)} title="Tolak Bukti Pembayaran"><form className="space-y-3" onSubmit={(e) => { e.preventDefault(); if (reject && reason.trim()) decision.mutate({ id: reject.id, approve: false, catatan: reason }) }}><p className="text-sm text-[var(--muted)]">Penolakan bersifat final. Alasan akan tercatat pada audit transaksi dan dikirim ke orang tua.</p><div className="rounded-lg bg-black/[0.03] p-3 text-sm dark:bg-white/[0.03]"><strong>{reject?.nama_siswa}</strong> • {formatRupiah(reject?.nominal_bayar ?? 0)}<div className="text-xs text-[var(--muted)]">{reject?.nama_item} • {reject?.no_kwitansi}</div></div><label className="block space-y-1 text-xs font-semibold"><span>Alasan penolakan</span><Textarea rows={3} value={reason} onChange={(e) => setReason(e.target.value)} required placeholder="Contoh: nominal transfer tidak sesuai" /></label><FormActions pending={decision.isPending} onClose={() => setReject(null)} submitLabel="Tolak & Kirim Alasan" /></form></Dialog>
  </Card>
}
