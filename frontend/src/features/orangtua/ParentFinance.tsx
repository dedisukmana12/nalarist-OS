import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CheckCircle2, CreditCard, Printer, QrCode, ReceiptText, Upload, Wallet } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, EmptyState, Input, Select, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { formatDateTime, formatRupiah, PortalError, PortalLoading, SectionTitle, StatCard, textValue } from '../portal/PortalUi'
import type { ParentFinance, ParentReceipt } from './types'

const billStatusLabel = (status: unknown) => {
  const s = String(status ?? '')
  if (s === 'belum_bayar') return 'Belum Dibayar'
  if (s === 'cicil') return 'Dicicil'
  if (s === 'lunas') return 'Lunas'
  if (s === 'bebas') return 'Bebas'
  return textValue(status)
}

export function ParentFinancePage({ childId }: { childId: number }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [payOpen, setPayOpen] = useState(false)
  const [selected, setSelected] = useState<number[]>([])
  const [methodId, setMethodId] = useState('')
  const [note, setNote] = useState('')
  const [file, setFile] = useState<File | null>(null)
  const [receipt, setReceipt] = useState<ParentReceipt | null>(null)
  const suffix = `?child=${childId}`
  const finance = useQuery({ queryKey: ['parent-finance', childId], queryFn: async () => (await apiFetch<ParentFinance>('/orangtua/finance' + suffix)).data })
  const payment = useMutation({
    mutationFn: () => { const form = new FormData(); form.append('child', String(childId)); form.append('metode_id', methodId); form.append('catatan', note); selected.forEach((id) => form.append('tagihan_ids[]', String(id))); if (file) form.append('bukti_file', file); return apiUpload('/orangtua/finance/payment', form) },
    onSuccess: () => { toast('Bukti pembayaran diterima. Menunggu verifikasi bendahara.', 'success'); setPayOpen(false); setSelected([]); setFile(null); setNote(''); void qc.invalidateQueries({ queryKey: ['parent-finance', childId] }); void qc.invalidateQueries({ queryKey: ['parent-overview', childId] }) },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const openReceipt = async (id: number) => { try { const response = await apiFetch<ParentReceipt>(`/orangtua/finance/receipt?id=${id}${suffix}`); setReceipt(response.data) } catch (error) { toast((error as Error).message, 'error') } }
  if (finance.isLoading) return <PortalLoading />
  if (finance.error || !finance.data) return <PortalError message={(finance.error as Error | null)?.message ?? 'Keuangan tidak tersedia.'} onRetry={() => void finance.refetch()} />
  const data = finance.data
  const openBills = data.ringkasan.tagihan.filter((row) => !['lunas', 'bebas'].includes(String(row.status)))
  const selectedTotal = openBills.filter((row) => selected.includes(Number(row.id))).reduce((sum, row) => sum + Math.max(0, Number(row.nominal_netto) - Number(row.total_terbayar)), 0)
  return (
    <div className="space-y-4">
      <SectionTitle title="Keuangan & Pembayaran" description="Tagihan, tunggakan, transaksi, metode bayar, dan bukti pembayaran transfer." action={<Button size="sm" onClick={() => { setSelected(openBills.map((row) => Number(row.id))); setPayOpen(true) }}><Upload size={14} /> Bayar / Upload Bukti</Button>} />
      <div className="grid gap-3 sm:grid-cols-3"><StatCard label="Sisa Tagihan" value={formatRupiah(data.ringkasan.total_tunggakan)} hint={`${data.ringkasan.open_count} tagihan terbuka`} icon={<Wallet size={18} />} /><StatCard label="Saldo Deposit" value={formatRupiah(data.ringkasan.saldo_deposit)} hint="Kelebihan pembayaran" icon={<CreditCard size={18} />} /><StatCard label="Tagihan Lunas" value={data.ringkasan.lunas_count} hint="Periode aktif" icon={<CheckCircle2 size={18} />} /></div>
      <Card><CardHeader>Tagihan Anak</CardHeader><div className="divide-y divide-[var(--border)]">{data.ringkasan.tagihan.map((row) => { const remaining = Math.max(0, Number(row.nominal_netto) - Number(row.total_terbayar)); const paid = ['lunas', 'bebas'].includes(String(row.status)); return <div key={String(row.id)} className="flex flex-wrap items-center gap-3 p-4">{!paid && <input type="checkbox" aria-label={`Pilih ${textValue(row.nama_item)}`} checked={selected.includes(Number(row.id))} onChange={(event) => setSelected((previous) => event.target.checked ? [...previous, Number(row.id)] : previous.filter((id) => id !== Number(row.id)))} />}<div className="min-w-0 flex-1"><div className="font-bold">{textValue(row.nama_item)}</div><div className="text-xs text-[var(--muted)]">{textValue(row.periode_label)} • Jatuh tempo {textValue(row.jatuh_tempo)}</div></div><div className="text-right"><div className="font-extrabold">{formatRupiah(String(row.nominal_netto ?? 0))}</div><div className="text-xs text-[var(--muted)]">Sisa {formatRupiah(remaining)}</div></div><Badge tone={paid ? 'success' : row.status === 'cicil' ? 'warning' : 'danger'}>{billStatusLabel(row.status)}</Badge></div> })}{data.ringkasan.tagihan.length === 0 && <EmptyState title="Belum ada tagihan" />}</div></Card>
      <div className="grid gap-4 lg:grid-cols-[1.15fr_.85fr]"><Card><CardHeader className="flex items-center gap-2"><ReceiptText size={16} /> Riwayat Transaksi</CardHeader><div className="divide-y divide-[var(--border)]">{data.transaksi.map((tx) => <div key={tx.id} className="flex flex-wrap items-center gap-3 p-3.5"><div className="min-w-0 flex-1"><div className="truncate text-sm font-bold">{tx.nama_item}</div><div className="text-xs text-[var(--muted)]">{tx.no_kwitansi} • {formatDateTime(tx.tanggal_bayar)}</div></div><div className="text-right"><div className="text-sm font-bold">{formatRupiah(tx.nominal_bayar)}</div><Badge tone={tx.status === 'sah' ? 'success' : tx.status === 'menunggu_verifikasi' ? 'warning' : 'danger'}>{tx.status === 'menunggu_verifikasi' ? 'Menunggu verifikasi' : tx.status}</Badge></div>{tx.status === 'sah' && <Button size="sm" variant="outline" onClick={() => void openReceipt(tx.id)}><Printer size={13} /> Kwitansi</Button>}</div>)}{data.transaksi.length === 0 && <EmptyState title="Belum ada transaksi" />}</div></Card><Card><CardHeader className="flex items-center gap-2"><QrCode size={16} /> Metode Pembayaran</CardHeader><div className="space-y-3 p-4">{data.metode.map((method) => <div key={method.id} className="rounded-xl border border-[var(--border)] p-3"><div className="flex items-center justify-between gap-2"><b className="text-sm">{method.nama}</b><Badge tone="info">{method.tipe}</Badge></div>{method.nomor_tujuan && <div className="mt-1 text-xs font-semibold">{method.nomor_tujuan}</div>}{method.atas_nama && <div className="text-xs text-[var(--muted)]">a.n. {method.atas_nama}</div>}{method.qris_image_url && <img src={method.qris_image_url} alt={`QRIS ${method.nama}`} className="mt-2 max-h-40 rounded-lg bg-white p-2" />}{method.instruksi && <p className="mt-2 text-xs text-[var(--muted)]">{method.instruksi}</p>}</div>)}{data.metode.length === 0 && <EmptyState title="Metode pembayaran belum tersedia" />}</div></Card></div>

      <Dialog open={payOpen} onClose={() => setPayOpen(false)} title="Bayar Tagihan">
        <div className="space-y-4">
          <div className="rounded-xl bg-teal-nos/10 p-3 text-sm"><div className="text-xs text-[var(--muted)]">Total tagihan dipilih</div><div className="text-xl font-extrabold text-teal-nos">{formatRupiah(selectedTotal)}</div></div>
          <Card className="p-3"><CardHeader>1. Transfer Manual & Upload Bukti</CardHeader><div className="mt-3 space-y-3"><label className="block text-xs font-semibold">Metode Pembayaran<Select className="mt-1" value={methodId} onChange={(event) => setMethodId(event.target.value)}><option value="">Pilih metode</option>{data.metode.map((method) => <option key={method.id} value={method.id}>{method.nama}</option>)}</Select></label><label className="block text-xs font-semibold">Bukti Transfer / QRIS<Input className="mt-1" type="file" accept=".pdf,.jpg,.jpeg,.png,.webp" onChange={(event) => setFile(event.target.files?.[0] ?? null)} /></label><label className="block text-xs font-semibold">Catatan<Textarea className="mt-1" value={note} onChange={(event) => setNote(event.target.value)} placeholder="Nama pengirim, bank, atau keterangan tambahan." /></label>{payment.error && <div className="text-xs font-semibold text-red-600">{(payment.error as Error).message}</div>}<Button className="w-full" onClick={() => payment.mutate()} disabled={payment.isPending || !methodId || !file || selected.length === 0}><Upload size={14} /> {payment.isPending ? 'Mengunggah…' : 'Kirim Bukti — Biaya Rp 0'}</Button></div></Card>
          <Card className="p-3"><CardHeader>Bayar Instan QRIS / Virtual Account</CardHeader><p className="mt-3 text-xs text-[var(--muted)]">Checkout instan belum tersedia karena adapter pembayaran resmi belum terhubung. Gunakan transfer manual dan unggah bukti pembayaran pada formulir di atas.</p></Card>
          <div className="flex justify-end"><Button variant="outline" onClick={() => setPayOpen(false)}>Tutup</Button></div>
        </div>
      </Dialog>

      <Dialog open={Boolean(receipt)} onClose={() => setReceipt(null)} title="Kwitansi Digital"><div className="space-y-3 text-sm"><div id="keuangan-print" className="space-y-3"><div className="text-center"><div className="font-extrabold">{textValue(receipt?.sekolah.sekolah)}</div><div className="text-xs text-[var(--muted)]">{textValue(receipt?.sekolah.alamat)}</div><div className="mt-2 font-bold">KWITANSI PEMBAYARAN</div></div><div className="border-y border-dashed border-[var(--border)] py-3"><div className="flex justify-between"><span>No. Kwitansi</span><b>{textValue(receipt?.transaksi.no_kwitansi)}</b></div><div className="flex justify-between"><span>Tanggal</span><b>{formatDateTime(String(receipt?.transaksi.tanggal_bayar ?? ''))}</b></div><div className="flex justify-between"><span>Nama Siswa</span><b>{textValue(receipt?.transaksi.nama_siswa)}</b></div><div className="flex justify-between"><span>Kelas</span><b>{textValue(receipt?.transaksi.nama_kelas)}</b></div><div className="flex justify-between"><span>Item</span><b>{textValue(receipt?.transaksi.nama_item)}</b></div><div className="flex justify-between"><span>Metode</span><b>{textValue(receipt?.transaksi.nama_metode)}</b></div><div className="mt-2 flex justify-between border-t border-[var(--border)] pt-2 text-base"><span>Jumlah</span><b>{formatRupiah(String(receipt?.transaksi.nominal_bayar ?? 0))}</b></div></div><div className="text-center text-xs font-semibold text-emerald-600">STATUS: SAH / TERVERIFIKASI</div></div><Button className="w-full" variant="outline" onClick={() => window.print()}><Printer size={14} /> Cetak Kwitansi</Button></div></Dialog>
    </div>
  )
}
