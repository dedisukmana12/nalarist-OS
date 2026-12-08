import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { FilePlus2, Search } from 'lucide-react'
import { apiFetch, ApiError } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Button, Card, CardHeader, Dialog, Input } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, QueryState, StatusBadge, formatDate, inputClass, selectClass } from './KeuanganShared'
import { FinanceDataTable } from './FinanceDataTable'
import type { FinanceInvoice, FinanceOptions } from './types'

const GenerateSchema = z.object({
  item_id: z.number().int().positive('Item wajib dipilih'),
  id_kelas: z.number().int().nonnegative(),
  periode_type: z.enum(['bulanan', 'tahunan', 'custom']),
  periode_ym: z.string().optional(),
  periode_label: z.string().trim().optional(),
  jatuh_tempo: z.string(),
}).superRefine((values, ctx) => {
  if (values.periode_type === 'bulanan' && (!values.periode_ym || !/^\d{4}-(0[1-9]|1[0-2])$/.test(values.periode_ym))) {
    ctx.addIssue({ code: z.ZodIssueCode.custom, path: ['periode_ym'], message: 'Bulan periode wajib diisi (YYYY-MM)' })
  }
  if (values.periode_type === 'custom' && (!values.periode_label || values.periode_label.trim().length < 3)) {
    ctx.addIssue({ code: z.ZodIssueCode.custom, path: ['periode_label'], message: 'Label periode minimal 3 karakter' })
  }
})
type GenerateForm = z.infer<typeof GenerateSchema>

export default function TagihanTab() {
  const qc = useQueryClient(); const { toast } = useToast(); const [classId, setClassId] = useState(''); const [itemId, setItemId] = useState(''); const [status, setStatus] = useState(''); const [search, setSearch] = useState('')
  const [open, setOpen] = useState(false)
  const defaultYm = new Date().toISOString().slice(0, 7)
  const { register, handleSubmit, reset, watch, formState: { errors } } = useForm<GenerateForm>({
    resolver: zodResolver(GenerateSchema),
    defaultValues: { item_id: 0, id_kelas: 0, periode_type: 'bulanan', periode_ym: defaultYm, periode_label: '', jatuh_tempo: '' },
  })
  const periodeType = watch('periode_type')
  useEffect(() => {
    if (open) reset({ item_id: 0, id_kelas: 0, periode_type: 'bulanan', periode_ym: new Date().toISOString().slice(0, 7), periode_label: '', jatuh_tempo: '' })
  }, [open, reset])
  const options = useQuery({ queryKey: ['keuangan-options'], queryFn: async () => (await apiFetch<FinanceOptions>('/keuangan/options')).data })
  const query = useQuery({ queryKey: ['keuangan-tagihan', classId, itemId, status, search], queryFn: async () => (await apiFetch<FinanceInvoice[]>('/keuangan/tagihan?id_kelas=' + classId + '&item_id=' + itemId + '&status=' + status + '&search=' + encodeURIComponent(search))).data })
  const generate = useMutation({
    mutationFn: (values: GenerateForm) => apiFetch('/keuangan/tagihan/generate', {
      method: 'POST',
      body: {
        item_id: values.item_id,
        id_kelas: values.id_kelas || undefined,
        periode_type: values.periode_type,
        periode_ym: values.periode_type === 'bulanan' ? values.periode_ym : undefined,
        periode_label: values.periode_label?.trim() || undefined,
        jatuh_tempo: values.jatuh_tempo,
      },
    }),
    onSuccess: (res) => { qc.invalidateQueries({ queryKey: ['keuangan-tagihan'] }); qc.invalidateQueries({ queryKey: ['keuangan-overview'] }); setOpen(false); toast(res.message, 'success') },
    onError: (error) => toast(error instanceof ApiError ? error.message : 'Generate tagihan gagal.', 'error'),
  })
  const rows = (query.data ?? []).filter((row) => !search || `${row.nama_siswa} ${row.nis} ${row.nama_item} ${row.periode_label}`.toLowerCase().includes(search.toLowerCase()))
  const columns = [
    { key: 'siswa', header: 'Siswa', render: (row: FinanceInvoice) => <><div className="font-semibold">{row.nama_siswa}</div><div className="text-xs text-[var(--muted)]">{row.nis} • {row.nama_kelas}</div></> },
    { key: 'item', header: 'Item / Periode', render: (row: FinanceInvoice) => <>{row.nama_item}<div className="text-xs text-[var(--muted)]">{row.periode_label}</div></> },
    { key: 'nominal', header: 'Nominal', render: (row: FinanceInvoice) => formatRupiah(row.nominal_netto) },
    { key: 'terbayar', header: 'Terbayar', render: (row: FinanceInvoice) => formatRupiah(row.total_terbayar) },
    { key: 'sisa', header: 'Sisa', render: (row: FinanceInvoice) => <strong>{formatRupiah(row.sisa ?? 0)}</strong> },
    { key: 'tempo', header: 'Jatuh Tempo', render: (row: FinanceInvoice) => <span className="text-xs">{formatDate(row.jatuh_tempo)}</span> },
    { key: 'status', header: 'Status', render: (row: FinanceInvoice) => <StatusBadge status={row.status} /> },
  ]
  return <Card><CardHeader className="flex flex-wrap items-center gap-2"><span>Tagihan Siswa</span><Button size="sm" className="ml-auto" onClick={() => setOpen(true)}><FilePlus2 size={13} /> Generate Tagihan Massal</Button></CardHeader><div className="flex flex-wrap gap-2 border-b border-[var(--border)] p-3"><div className="relative min-w-56 flex-1"><Search size={14} className="absolute left-3 top-2.5 text-[var(--muted)]" /><Input className="pl-8" placeholder="Cari siswa / item / periode…" value={search} onChange={(e) => setSearch(e.target.value)} /></div><select className={inputClass + ' max-w-44'} value={classId} onChange={(e) => setClassId(e.target.value)}><option value="">Semua kelas</option>{options.data?.classes.map((row) => <option key={row.id_kelas} value={row.id_kelas}>{row.nama_kelas}</option>)}</select><select className={inputClass + ' max-w-48'} value={itemId} onChange={(e) => setItemId(e.target.value)}><option value="">Semua item</option>{options.data?.items.map((row) => <option key={row.id} value={row.id}>{row.nama}</option>)}</select><select className={inputClass + ' max-w-40'} value={status} onChange={(e) => setStatus(e.target.value)}><option value="">Semua status</option>{['belum_bayar', 'cicil', 'lunas', 'bebas'].map((value) => <option key={value}>{value}</option>)}</select></div><QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} /><FinanceDataTable columns={columns} rows={rows} getRowKey={(row) => row.id} resetKey={classId + itemId + status + search} loading={query.isLoading} emptyTitle="Belum ada tagihan" />
    <Dialog open={open} onClose={() => setOpen(false)} title="Generate Tagihan Massal"><form className="space-y-3" onSubmit={handleSubmit((values) => generate.mutate(values))}><p className="text-sm text-[var(--muted)]">Tagihan dibuat untuk seluruh siswa aktif pada kelas/periode. Item sukarela tidak dibuatkan tunggakan dan duplikat akan dilewati.</p><FormField label="Item pembayaran wajib" error={errors.item_id?.message}><select className={selectClass} {...register('item_id', { valueAsNumber: true })}><option value={0}>Pilih item</option>{options.data?.items.filter((row) => row.sifat_tagihan === 'wajib').map((row) => <option key={row.id} value={row.id}>{row.nama} • {formatRupiah(row.nominal_default)}</option>)}</select></FormField><FormField label="Kelas"><select className={selectClass} {...register('id_kelas', { valueAsNumber: true })}><option value={0}>Semua kelas</option>{options.data?.classes.map((row) => <option key={row.id_kelas} value={row.id_kelas}>{row.nama_kelas}</option>)}</select></FormField><FormField label="Mode periode"><select className={selectClass} {...register('periode_type')}><option value="bulanan">Bulanan (YYYY-MM)</option><option value="tahunan">Tahunan (Per Tahun Pelajaran)</option><option value="custom">Kustom</option></select></FormField>{periodeType === 'bulanan' && <FormField label="Bulan periode" error={errors.periode_ym?.message}><Input type="month" {...register('periode_ym')} /></FormField>}<FormField label={periodeType === 'custom' ? 'Label periode' : 'Label tampilan (opsional)'} error={errors.periode_label?.message}><Input {...register('periode_label')} placeholder={periodeType === 'bulanan' ? 'Otomatis dari bulan (mis. November 2026)' : (periodeType === 'tahunan' ? 'Otomatis dari tahun pelajaran' : 'Contoh: Ujian Akhir Semester 2026')} /></FormField><FormField label="Jatuh tempo"><Input type="date" {...register('jatuh_tempo')} /></FormField><FormActions pending={generate.isPending} onClose={() => setOpen(false)} submitLabel="Generate Tagihan" /></form></Dialog>
  </Card>
}
