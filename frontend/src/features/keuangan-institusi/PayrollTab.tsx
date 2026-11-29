import { useState } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Banknote, Pencil, Printer, Sparkles, Trash2 } from 'lucide-react'
import { apiFetch, ApiError } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Badge, Button, Card, CardHeader, Input, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { FormField, StatusBadge, formatDate } from '../keuangan/KeuanganShared'
import { FinanceDataTable } from '../keuangan/FinanceDataTable'
import { PayrollDialog, PayslipDialog } from './InstitusiDialogs'
import type { InstitutionOverview, PayrollItem } from './types'

export default function PayrollTab({ data, month, canInput }: { data: InstitutionOverview; month: string; canInput: boolean }) {
  const qc = useQueryClient(); const { toast } = useToast(); const [record, setRecord] = useState<PayrollItem | null>(null); const [edit, setEdit] = useState(false); const [pay, setPay] = useState<PayrollItem | null>(null); const [remove, setRemove] = useState<PayrollItem | null>(null); const [reason, setReason] = useState(''); const [slip, setSlip] = useState<number | null>(null); const [filter, setFilter] = useState('')
  const refresh = () => qc.invalidateQueries({ queryKey: ['keuangan-institusi-overview'] })
  const generate = useMutation({ mutationFn: () => apiFetch('/keuangan/institusi/payroll/generate', { method: 'POST', body: { bulan: month } }), onSuccess: (res) => { refresh(); toast(res.message, 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'Generate payroll gagal.', 'error') })
  const save = useMutation({ mutationFn: (body: Record<string, unknown>) => apiFetch('/keuangan/institusi/payroll/save', { method: 'POST', body }), onSuccess: () => { setEdit(false); refresh(); toast('Slip gaji disimpan.', 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'Slip gaji gagal disimpan.', 'error') })
  const payMut = useMutation({ mutationFn: () => apiFetch('/keuangan/institusi/payroll/pay', { method: 'POST', body: { id: pay?.id } }), onSuccess: (res) => { setPay(null); refresh(); toast(res.message, 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'Pembayaran payroll gagal.', 'error') })
  const deleteMut = useMutation({ mutationFn: () => apiFetch('/keuangan/institusi/payroll/delete', { method: 'POST', body: { id: remove?.id, alasan: reason } }), onSuccess: () => { setRemove(null); setReason(''); refresh(); toast('Draft slip dihapus.', 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'Slip gagal dihapus.', 'error') })
  const rows = data.payroll.filter((row) => !filter || `${row.nama_pegawai} ${row.jabatan}`.toLowerCase().includes(filter.toLowerCase()))
  const columns = [
    { key: 'pegawai', header: 'Pegawai', render: (row: PayrollItem) => <><div className="font-semibold">{row.nama_pegawai}</div><div className="text-xs text-[var(--muted)]">{row.jabatan}</div></> },
    { key: 'pokok', header: 'Gaji Pokok', render: (row: PayrollItem) => formatRupiah(row.gaji_pokok) },
    { key: 'tunjangan', header: 'Tunjangan', render: (row: PayrollItem) => formatRupiah(row.tunjangan_jabatan) },
    { key: 'honor', header: 'Honor', render: (row: PayrollItem) => formatRupiah(row.honor_mengajar) },
    { key: 'potongan', header: 'Potongan', render: (row: PayrollItem) => formatRupiah(row.potongan) },
    { key: 'bersih', header: 'Total Bersih', render: (row: PayrollItem) => <strong>{formatRupiah(row.total_bersih)}</strong> },
    { key: 'status', header: 'Status', render: (row: PayrollItem) => <><StatusBadge status={row.status_bayar} /><div className="text-[11px] text-[var(--muted)]">{formatDate(row.tanggal_bayar)}</div></> },
    { key: 'aksi', header: 'Aksi', render: (row: PayrollItem) => <div className="flex flex-wrap gap-1"><Button size="sm" variant="outline" onClick={() => setSlip(row.id)}><Printer size={12} /> Slip</Button>{canInput && row.status_bayar === 'draft' && <><Button size="sm" variant="outline" onClick={() => { setRecord(row); setEdit(true) }}><Pencil size={12} /></Button><Button size="sm" variant="success" disabled={row.total_bersih <= 0} onClick={() => setPay(row)}><Banknote size={12} /> Bayar</Button><Button size="sm" variant="danger" onClick={() => { setRemove(row); setReason('') }}><Trash2 size={12} /></Button></>}</div> },
  ]
  return <Card><CardHeader className="flex flex-wrap items-center gap-2"><span>Payroll &amp; Honorarium GTK</span><Badge tone="danger">KONFIDENSIAL</Badge><div className="ml-auto flex flex-wrap gap-2"><Input className="max-w-56" placeholder="Cari pegawai…" value={filter} onChange={(e) => setFilter(e.target.value)} />{canInput && <Button size="sm" variant="outline" onClick={() => generate.mutate()} disabled={generate.isPending}><Sparkles size={13} /> Generate {month}</Button>}</div></CardHeader><FinanceDataTable columns={columns} rows={rows} getRowKey={(row) => row.id} resetKey={filter} emptyTitle={'Belum ada slip payroll pada bulan ' + month} /><PayrollDialog open={edit} onClose={() => setEdit(false)} record={record} onSubmit={(body) => save.mutate(body)} pending={save.isPending} /><PayslipDialog open={slip !== null} onClose={() => setSlip(null)} id={slip} /><ConfirmDialog open={pay !== null} onClose={() => setPay(null)} onConfirm={() => payMut.mutate()} title="Tandai Gaji Dibayar" description="Slip akan ditandai dibayar dan transaksi BKU payroll dibuat secara atomik." confirmLabel="Bayar & Catat BKU" variant="success" loading={payMut.isPending} /><ConfirmDialog open={remove !== null} onClose={() => setRemove(null)} onConfirm={() => reason.trim() && deleteMut.mutate()} title="Hapus Draft Slip Gaji" description="Slip yang sudah dibayar tidak dapat dihapus." confirmLabel="Hapus Draft" loading={deleteMut.isPending}><FormField label="Alasan audit"><Textarea rows={2} value={reason} onChange={(e) => setReason(e.target.value)} required /></FormField></ConfirmDialog></Card>
}
