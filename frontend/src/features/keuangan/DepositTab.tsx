import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { History, Plus, Search } from 'lucide-react'
import { apiFetch, ApiError } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Button, Card, CardHeader, Dialog, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, Metric, QueryState, StatusBadge, formatDate, selectClass } from './KeuanganShared'
import { FinanceDataTable } from './FinanceDataTable'
import type { DepositMutation, DepositRow, FinanceOptions } from './types'

const MutationSchema = z.object({ id_siswa: z.number().int().positive('Siswa wajib dipilih'), tipe: z.enum(['kredit', 'debit_refund', 'koreksi']), arah: z.enum(['tambah', 'kurangi']), nominal: z.number().positive('Nominal harus lebih dari 0'), alasan: z.string().trim().min(3, 'Alasan wajib diisi') })
type MutationForm = z.infer<typeof MutationSchema>
export default function DepositTab() {
  const qc = useQueryClient(); const { toast } = useToast(); const [search, setSearch] = useState(''); const [open, setOpen] = useState(false); const [history, setHistory] = useState<number | null>(null)
  const { register, handleSubmit, reset, watch, formState: { errors } } = useForm<MutationForm>({ resolver: zodResolver(MutationSchema), defaultValues: { id_siswa: 0, tipe: 'kredit', arah: 'tambah', nominal: 0, alasan: '' } })
  const tipe = watch('tipe')
  const options = useQuery({ queryKey: ['keuangan-options'], queryFn: async () => (await apiFetch<FinanceOptions>('/keuangan/options')).data })
  const query = useQuery({ queryKey: ['keuangan-deposit'], queryFn: async () => (await apiFetch<DepositRow[]>('/keuangan/deposit')).data })
  const mutations = useQuery({ queryKey: ['keuangan-deposit-mutasi', history], queryFn: async () => (await apiFetch<DepositMutation[]>('/keuangan/deposit/mutasi?id_siswa=' + history)).data, enabled: history !== null })
  const save = useMutation({ mutationFn: (values: MutationForm) => apiFetch<{ id_siswa: number; saldo: number; tipe: string }>('/keuangan/deposit/mutate', { method: 'POST', body: { ...values, delta: values.tipe === 'koreksi' ? (values.arah === 'kurangi' ? -values.nominal : values.nominal) : undefined } }), onSuccess: (res) => { qc.invalidateQueries({ queryKey: ['keuangan-deposit'] }); qc.invalidateQueries({ queryKey: ['keuangan-student-card'] }); setOpen(false); reset(); toast(res.message + ' Saldo: ' + formatRupiah(res.data.saldo), 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'Mutasi deposit gagal.', 'error') })
  const rows = (query.data ?? []).filter((row) => !search || `${row.nama_siswa} ${row.nis}`.toLowerCase().includes(search.toLowerCase()))
  const columns = [
    { key: 'siswa', header: 'Siswa', render: (row: DepositRow) => <><div className="font-semibold">{row.nama_siswa}</div><div className="text-xs text-[var(--muted)]">{row.nis}</div></> },
    { key: 'kelas', header: 'Kelas', render: (row: DepositRow) => row.nama_kelas ?? '-' },
    { key: 'saldo', header: 'Saldo', render: (row: DepositRow) => <strong className="text-teal-700 dark:text-teal-300">{formatRupiah(row.saldo)}</strong> },
    { key: 'aksi', header: 'Aksi', render: (row: DepositRow) => <Button size="sm" variant="outline" onClick={() => setHistory(row.id_siswa)}><History size={12} /> Riwayat</Button> },
  ]
  const mutationColumns = [
    { key: 'tanggal', header: 'Tanggal', render: (row: DepositMutation) => <span className="text-xs">{formatDate(row.created_at)}</span> },
    { key: 'tipe', header: 'Tipe', render: (row: DepositMutation) => <StatusBadge status={row.tipe} /> },
    { key: 'nominal', header: 'Nominal', render: (row: DepositMutation) => <strong>{formatRupiah(row.nominal)}</strong> },
    { key: 'keterangan', header: 'Keterangan', render: (row: DepositMutation) => row.keterangan },
    { key: 'pencatat', header: 'Pencatat', render: (row: DepositMutation) => row.nama_pencatat ?? '-' },
  ]
  return <div className="space-y-4"><div className="grid gap-3 sm:grid-cols-3"><Metric label="Siswa dengan Saldo" value={query.data?.length ?? 0} /><Metric label="Total Saldo Deposit" value={formatRupiah((query.data ?? []).reduce((sum, row) => sum + row.saldo, 0))} /><Metric label="Mutasi" value="Audit immutable" hint="Kredit, refund, koreksi" /></div><Card><CardHeader className="flex flex-wrap items-center gap-2"><span>Saldo Deposit Siswa</span><Button size="sm" className="ml-auto" onClick={() => { reset(); setOpen(true) }}><Plus size={13} /> Mutasi Deposit</Button></CardHeader><div className="relative border-b border-[var(--border)] p-3"><Search size={14} className="absolute left-5 top-3.5 text-[var(--muted)]" /><Input className="pl-8" placeholder="Cari siswa / NIS…" value={search} onChange={(e) => setSearch(e.target.value)} /></div><QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} /><FinanceDataTable columns={columns} rows={rows} getRowKey={(row) => row.id_siswa} resetKey={search} loading={query.isLoading} emptyTitle="Tidak ada saldo deposit positif" /></Card>
    <Dialog open={open} onClose={() => setOpen(false)} title="Mutasi Saldo Deposit"><form className="space-y-3" onSubmit={handleSubmit((values) => save.mutate(values))}><FormField label="Siswa" error={errors.id_siswa?.message}><select className={selectClass} {...register('id_siswa', { valueAsNumber: true })}><option value={0}>Pilih siswa</option>{options.data?.students.map((row) => <option key={row.id_siswa} value={row.id_siswa}>{row.nama} • {row.nis}</option>)}</select></FormField><FormField label="Tipe mutasi"><select className={selectClass} {...register('tipe')}><option value="kredit">Kredit / tambah saldo</option><option value="debit_refund">Debit / refund</option><option value="koreksi">Koreksi saldo</option></select></FormField>{tipe === 'koreksi' && <FormField label="Arah koreksi"><select className={selectClass} {...register('arah')}><option value="tambah">Tambah saldo</option><option value="kurangi">Kurangi saldo</option></select></FormField>}<FormField label="Nominal" error={errors.nominal?.message}><Input type="number" min="0.01" step="0.01" {...register('nominal', { valueAsNumber: true })} /></FormField><FormField label="Alasan audit" error={errors.alasan?.message}><Textarea rows={3} {...register('alasan')} /></FormField><FormActions pending={save.isPending} onClose={() => setOpen(false)} submitLabel="Simpan Mutasi" /></form></Dialog>
    <Dialog open={history !== null} onClose={() => setHistory(null)} title="Riwayat Mutasi Deposit" wide><QueryState loading={mutations.isLoading} error={mutations.error} onRetry={() => mutations.refetch()} /><FinanceDataTable columns={mutationColumns} rows={mutations.data ?? []} getRowKey={(row) => row.id} loading={mutations.isLoading} emptyTitle="Belum ada mutasi" /></Dialog>
  </div>
}
