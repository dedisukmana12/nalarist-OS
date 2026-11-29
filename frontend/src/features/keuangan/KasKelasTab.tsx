import { useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Eye, Plus, Trash2 } from 'lucide-react'
import { apiFetch, apiUpload, ApiError } from '../../lib/api-client'
import { formatRupiah } from '../../lib/utils'
import { Button, Card, CardHeader, Dialog, Input, Textarea } from '../../components/ui/ui'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField, Metric, PrintButton, QueryState, formatDate, inputClass, selectClass } from './KeuanganShared'
import { FinanceDataTable } from './FinanceDataTable'
import type { ClassCashData, ClassCashMutation } from './types'

const MutationSchema = z.object({ tipe: z.enum(['masuk_iuran', 'masuk_lain', 'keluar']), id_siswa: z.number().int().nonnegative(), tanggal: z.string().regex(/^\d{4}-\d{2}-\d{2}$/), nominal: z.number().positive('Nominal harus lebih dari 0'), keterangan: z.string().trim().min(3, 'Keterangan wajib diisi') }).superRefine((value, context) => {
  if (value.tipe === 'masuk_iuran' && value.id_siswa <= 0) context.addIssue({ code: z.ZodIssueCode.custom, path: ['id_siswa'], message: 'Siswa wajib dipilih' })
})
type MutationForm = z.infer<typeof MutationSchema>
export default function KasKelasTab({ canMutate }: { canMutate: boolean }) {
  const qc = useQueryClient(); const { toast } = useToast(); const [classId, setClassId] = useState(''); const [open, setOpen] = useState(false); const [target, setTarget] = useState<ClassCashMutation | null>(null); const [reason, setReason] = useState(''); const [file, setFile] = useState<File | null>(null)
  const { register, handleSubmit, reset, watch, formState: { errors } } = useForm<MutationForm>({ resolver: zodResolver(MutationSchema), defaultValues: { tipe: 'masuk_iuran', id_siswa: 0, tanggal: new Date().toISOString().slice(0, 10), nominal: 0, keterangan: '' } })
  const tipe = watch('tipe')
  const query = useQuery({ queryKey: ['keuangan-kas-kelas', classId], queryFn: async () => (await apiFetch<ClassCashData>('/keuangan/kas-kelas?id_kelas=' + classId)).data })
  const data = query.data; const active = data?.config.kas_kelas_aktif === '1'
  const save = useMutation({ mutationFn: (values: MutationForm) => { const body = new FormData(); body.append('id_kelas', String(data?.selected_kelas_id ?? '')); Object.entries(values).forEach(([key, value]) => body.append(key, String(value))); if (file) body.append('bukti_file', file); return apiUpload('/keuangan/kas-kelas/mutasi', body) }, onSuccess: () => { qc.invalidateQueries({ queryKey: ['keuangan-kas-kelas'] }); setOpen(false); setFile(null); reset(); toast('Mutasi Kas Kelas berhasil dicatat.', 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'Mutasi kas kelas gagal.', 'error') })
  const remove = useMutation({ mutationFn: () => apiFetch('/keuangan/kas-kelas/delete', { method: 'POST', body: { id: target?.id, reason } }), onSuccess: () => { qc.invalidateQueries({ queryKey: ['keuangan-kas-kelas'] }); setTarget(null); setReason(''); toast('Mutasi kas kelas dihapus dan diaudit.', 'success') }, onError: (error) => toast(error instanceof ApiError ? error.message : 'Mutasi gagal dihapus.', 'error') })
  const columns = [
    { key: 'tanggal', header: 'Tanggal', render: (row: ClassCashMutation) => <span className="text-xs">{formatDate(row.tanggal)}</span> },
    { key: 'tipe', header: 'Tipe', render: (row: ClassCashMutation) => row.tipe.replace(/_/g, ' ') },
    { key: 'siswa', header: 'Siswa', render: (row: ClassCashMutation) => row.nama_siswa ?? '-' },
    { key: 'keterangan', header: 'Keterangan', render: (row: ClassCashMutation) => <>{row.keterangan}<div className="text-xs text-[var(--muted)]">{row.pencatat_nama}</div></> },
    { key: 'nominal', header: 'Nominal', render: (row: ClassCashMutation) => <strong className={row.tipe === 'keluar' ? 'text-red-600' : 'text-emerald-700'}>{row.tipe === 'keluar' ? '-' : '+'}{formatRupiah(row.nominal)}</strong> },
    { key: 'bukti', header: 'Bukti', render: (row: ClassCashMutation) => row.bukti_file && <a href={'/api/v1/keuangan/bukti?mutasi_id=' + row.id} target="_blank" rel="noreferrer" className="inline-flex items-center gap-1 text-xs text-teal-700"><Eye size={12} /> Lihat</a> },
    { key: 'aksi', header: 'Aksi', render: (row: ClassCashMutation) => canMutate && <Button size="sm" variant="danger" onClick={() => { setTarget(row); setReason('') }}><Trash2 size={12} /> Hapus</Button> },
  ]
  const recapColumns = [
    { key: 'kelas', header: 'Kelas', render: (row: ClassCashData['recap'][number]) => <strong>{row.nama_kelas}</strong> },
    { key: 'masuk', header: 'Masuk', render: (row: ClassCashData['recap'][number]) => formatRupiah(row.total_masuk) },
    { key: 'keluar', header: 'Keluar', render: (row: ClassCashData['recap'][number]) => formatRupiah(row.total_keluar) },
    { key: 'saldo', header: 'Saldo', render: (row: ClassCashData['recap'][number]) => <strong>{formatRupiah(row.saldo)}</strong> },
  ]
  return <div className="space-y-4"><Card><CardHeader className="flex flex-wrap items-center gap-2 print-hidden"><span>Kas Kelas — Ledger Terpisah</span><select className={inputClass + ' ml-auto max-w-56'} value={classId || data?.selected_kelas_id || ''} onChange={(e) => setClassId(e.target.value)}>{data?.classes.map((row) => <option key={row.id_kelas} value={row.id_kelas}>{row.nama_kelas}</option>)}</select><PrintButton /><Button size="sm" disabled={!canMutate || !active} onClick={() => { reset(); setFile(null); setOpen(true) }}><Plus size={13} /> Mutasi</Button></CardHeader><QueryState loading={query.isLoading} error={query.error} onRetry={() => query.refetch()} />{data && <div id="keuangan-print" className="space-y-4 p-4"><div><div className="text-lg font-extrabold">REKAP KAS KELAS</div><div className="text-xs text-[var(--muted)]">{data.selected_kelas?.nama_kelas} • TP {data.period.tahun} • Semester {data.period.semester}</div></div><div className="grid gap-3 sm:grid-cols-3"><Metric label="Total Masuk" value={formatRupiah(data.summary.total_masuk)} /><Metric label="Total Keluar" value={formatRupiah(data.summary.total_keluar)} /><Metric label="Saldo Akhir" value={formatRupiah(data.summary.saldo)} /></div>{!active && <div className="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-800">Kas Kelas sedang dinonaktifkan oleh kebijakan sekolah.</div>}<FinanceDataTable columns={columns} rows={data.mutasi} getRowKey={(row) => row.id} loading={query.isLoading} emptyTitle="Belum ada mutasi kas kelas" /><FinanceDataTable columns={recapColumns} rows={data.recap} getRowKey={(row) => row.id_kelas} emptyTitle="Belum ada kelas" /></div>}</Card>
    <Dialog open={open} onClose={() => setOpen(false)} title="Catat Mutasi Kas Kelas"><form className="space-y-3" onSubmit={handleSubmit((values) => save.mutate(values))}><FormField label="Tipe mutasi"><select className={selectClass} {...register('tipe')}><option value="masuk_iuran">Masuk — iuran siswa</option><option value="masuk_lain">Masuk — penerimaan lain</option><option value="keluar">Keluar — pengeluaran</option></select></FormField>{tipe === 'masuk_iuran' && <FormField label="Siswa" error={errors.id_siswa?.message}><select className={selectClass} {...register('id_siswa', { valueAsNumber: true })}><option value={0}>Pilih siswa kelas</option>{data?.students.map((row) => <option key={row.id_siswa} value={row.id_siswa}>{row.nama} • {row.nis}</option>)}</select></FormField>}<div className="grid gap-3 sm:grid-cols-2"><FormField label="Tanggal"><Input type="date" {...register('tanggal')} /></FormField><FormField label="Nominal" error={errors.nominal?.message}><Input type="number" min="0.01" step="0.01" {...register('nominal', { valueAsNumber: true })} /></FormField></div><FormField label="Keterangan" error={errors.keterangan?.message}><Textarea rows={2} {...register('keterangan')} /></FormField><FormField label="Bukti (opsional, maks. 2 MB)"><Input type="file" accept="image/png,image/jpeg,image/webp,application/pdf" onChange={(e) => setFile(e.target.files?.[0] ?? null)} /></FormField><FormActions pending={save.isPending} onClose={() => setOpen(false)} submitLabel="Simpan Mutasi" /></form></Dialog>
    <ConfirmDialog open={target !== null} onClose={() => setTarget(null)} onConfirm={() => reason.trim() && remove.mutate()} title="Hapus Mutasi Kas Kelas" description="Saldo akan dihitung ulang. Snapshot dan alasan penghapusan disimpan pada audit." confirmLabel="Hapus & Audit" loading={remove.isPending}><FormField label="Alasan penghapusan"><Textarea rows={3} value={reason} onChange={(e) => setReason(e.target.value)} required /></FormField></ConfirmDialog>
  </div>
}
