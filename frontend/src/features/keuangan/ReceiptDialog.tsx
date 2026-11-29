import { useQuery } from '@tanstack/react-query'
import { Printer, X } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Button, Dialog } from '../../components/ui/ui'
import { QueryState, StatusBadge, formatDate } from './KeuanganShared'
import type { Receipt } from './types'

export default function ReceiptDialog({ id, onClose }: { id: number | null; onClose: () => void }) {
  const query = useQuery({ queryKey: ['keuangan-kwitansi', id], queryFn: async () => (await apiFetch<Receipt>('/keuangan/kwitansi?id=' + id)).data, enabled: id !== null })
  const receipt = query.data
  return <Dialog open={id !== null} onClose={onClose} title="Kwitansi Digital" wide>
    <QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} />
    {receipt && <div id="keuangan-print" className="space-y-5 text-sm">
      <div className="flex items-start justify-between border-b border-[var(--border)] pb-4"><div><div className="text-lg font-extrabold">KWITANSI PEMBAYARAN</div><div className="text-xs text-[var(--muted)]">Keuangan Siswa • NOS</div></div><StatusBadge status={receipt.status} /></div>
      <div className="grid gap-4 sm:grid-cols-2"><div><div className="text-xs text-[var(--muted)]">No. Kwitansi</div><div className="font-bold">{receipt.no_kwitansi}</div></div><div><div className="text-xs text-[var(--muted)]">Tanggal</div><div className="font-semibold">{formatDate(receipt.tanggal_bayar)}</div></div><div><div className="text-xs text-[var(--muted)]">Siswa</div><div className="font-bold">{receipt.nama_siswa}</div><div className="text-xs">{receipt.nis} • {receipt.nama_kelas ?? '-'}</div></div><div><div className="text-xs text-[var(--muted)]">Item / Periode</div><div className="font-semibold">{receipt.nama_item}</div><div className="text-xs">{receipt.periode_label ?? 'Sukarela'}</div></div></div>
      <table><tbody><tr><td>Metode pembayaran</td><td className="text-right">{receipt.nama_metode}</td></tr><tr><td>Nominal diterapkan</td><td className="text-right font-semibold">{formatRupiah(receipt.nominal_diterapkan)}</td></tr>{receipt.pakai_deposit > 0 && <tr><td>Saldo deposit digunakan</td><td className="text-right">{formatRupiah(receipt.pakai_deposit)}</td></tr>}<tr><td className="font-bold">Total dibukukan</td><td className="text-right text-lg font-extrabold">{formatRupiah(receipt.nominal_diterapkan)}</td></tr></tbody></table>
      {receipt.status === 'void' && <div className="rounded-lg border border-red-200 p-3 text-red-700">Dibatalkan: {receipt.void_reason}</div>}
      <div className="grid gap-4 border-t border-[var(--border)] pt-4 sm:grid-cols-2"><div className="text-center"><div className="text-xs text-[var(--muted)]">Pencatat</div><div className="mt-8 font-semibold">{receipt.kasir_nama ?? 'Bendahara'}</div></div><div className="text-center"><div className="text-xs text-[var(--muted)]">Penerima</div><div className="mt-8 font-semibold">&nbsp;</div></div></div>
      <div className="flex justify-end gap-2 print-hidden"><Button variant="outline" onClick={onClose}><X size={14} /> Tutup</Button><Button onClick={() => window.print()}><Printer size={14} /> Cetak Kwitansi</Button></div>
    </div>}
  </Dialog>
}
