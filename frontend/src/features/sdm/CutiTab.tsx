import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { CalendarDays, Check, Plus, X } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Textarea } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField } from '../master/MasterShared'
import { inputClass, SdmEmpty, SdmError, selectClass } from './SdmShared'
import type { CutiRow, ListData, Pegawai, SdmOptions } from './types'

const EMPTY_PEGAWAI: Pegawai[] = []

const Schema = z.object({ id_pegawai: z.number().int().nonnegative(), jenis: z.enum(['izin', 'sakit', 'cuti_tahunan', 'cuti_melahirkan', 'dinas_luar']), tanggal_mulai: z.string().min(1), tanggal_selesai: z.string().min(1), alasan: z.string().trim().min(3, 'Alasan minimal 3 karakter'), bukti_url: z.string() })
type Form = z.infer<typeof Schema>

export default function CutiTab() {
  const qc = useQueryClient(); const { toast } = useToast()
  const [open, setOpen] = useState(false)
  const [decision, setDecision] = useState<{ row: CutiRow; status: 'disetujui' | 'ditolak' } | null>(null)
  const query = useQuery({ queryKey: ['sdm-cuti'], queryFn: async () => (await apiFetch<ListData<CutiRow>>('/sdm/cuti')).data })
  const options = useQuery({ queryKey: ['sdm-options'], queryFn: async () => (await apiFetch<SdmOptions>('/sdm/options')).data, enabled: query.data?.can_manage === true })
  const process = useMutation({ mutationFn: (value: { row: CutiRow; status: 'disetujui' | 'ditolak' }) => apiFetch('/sdm/cuti/process', { method: 'POST', body: { id: value.row.id, status: value.status } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-cuti'] }); qc.invalidateQueries({ queryKey: ['sdm-presensi'] }); setDecision(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <Card><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><CalendarDays size={16} /> Izin & Cuti</span><Button size="sm" onClick={() => setOpen(true)}><Plus size={13} /> Ajukan</Button></CardHeader><SdmError error={query.error} /><DataTable<CutiRow> rows={query.data?.items ?? []} getRowKey={(row) => row.id} loading={query.isLoading} emptyTitle="Belum ada pengajuan izin/cuti" columns={[
    { key: 'pegawai', header: 'Pegawai', render: (row) => <div><strong>{row.nama_lengkap}</strong><div className="text-xs text-[var(--muted)]">{row.jabatan || '-'}</div></div> },
    { key: 'jenis', header: 'Jenis', render: (row) => <Badge tone="info">{row.jenis}</Badge> }, { key: 'tanggal', header: 'Tanggal', render: (row) => `${row.tanggal_mulai} s/d ${row.tanggal_selesai}` }, { key: 'alasan', header: 'Alasan', render: (row) => <span className="text-xs">{row.alasan}</span> }, { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'disetujui' ? 'success' : row.status === 'ditolak' ? 'danger' : 'warning'}>{row.status}</Badge> },
    ...(query.data?.can_manage ? [{ key: 'aksi', header: 'Aksi', render: (row: CutiRow) => row.status === 'menunggu' ? <div className="flex gap-1.5"><Button size="sm" variant="success" onClick={() => setDecision({ row, status: 'disetujui' })}><Check size={12} /> Setujui</Button><Button size="sm" variant="danger" onClick={() => setDecision({ row, status: 'ditolak' })}><X size={12} /> Tolak</Button></div> : '-' }] : []),
  ]} /><CutiDialog open={open} onClose={() => setOpen(false)} canManage={query.data?.can_manage ?? false} pegawai={options.data?.pegawai ?? EMPTY_PEGAWAI} />
    <ConfirmDialog open={Boolean(decision)} onClose={() => setDecision(null)} onConfirm={() => decision && process.mutate(decision)} title={decision?.status === 'disetujui' ? 'Setujui Cuti?' : 'Tolak Cuti?'} description={decision ? `${decision.row.nama_lengkap}: ${decision.row.jenis}, ${decision.row.tanggal_mulai} s/d ${decision.row.tanggal_selesai}` : ''} confirmLabel={decision?.status === 'disetujui' ? 'Setujui' : 'Tolak'} loading={process.isPending} />
  </Card>
}

function CutiDialog({ open, onClose, canManage, pegawai }: { open: boolean; onClose: () => void; canManage: boolean; pegawai: SdmOptions['pegawai'] }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<Form>({ resolver: zodResolver(Schema), defaultValues: { id_pegawai: 0, jenis: 'izin', tanggal_mulai: new Date().toISOString().slice(0, 10), tanggal_selesai: new Date().toISOString().slice(0, 10), alasan: '', bukti_url: '' } })
  useEffect(() => { if (open) reset({ id_pegawai: canManage ? 0 : pegawai[0]?.id ?? 0, jenis: 'izin', tanggal_mulai: new Date().toISOString().slice(0, 10), tanggal_selesai: new Date().toISOString().slice(0, 10), alasan: '', bukti_url: '' }) }, [open, canManage, pegawai, reset])
  const save = useMutation({ mutationFn: (values: Form) => apiFetch('/sdm/cuti/save', { method: 'POST', body: values }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-cuti'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} title="Pengajuan Izin / Cuti"><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">{canManage && <FormField label="Pegawai" error={errors.id_pegawai?.message}><select {...register('id_pegawai', { valueAsNumber: true })} className={selectClass}><option value={0}>Pilih pegawai</option>{pegawai.map((item) => <option key={item.id} value={item.id}>{item.nama_lengkap}</option>)}</select></FormField>}<FormField label="Jenis"><select {...register('jenis')} className={selectClass}><option value="izin">Izin</option><option value="sakit">Sakit</option><option value="cuti_tahunan">Cuti Tahunan</option><option value="cuti_melahirkan">Cuti Melahirkan</option><option value="dinas_luar">Dinas Luar</option></select></FormField><div className="grid grid-cols-2 gap-2"><FormField label="Mulai"><Input type="date" {...register('tanggal_mulai')} /></FormField><FormField label="Selesai"><Input type="date" {...register('tanggal_selesai')} /></FormField></div><FormField label="Alasan" error={errors.alasan?.message}><Textarea {...register('alasan')} rows={3} /></FormField><FormField label="URL Bukti"><Input {...register('bukti_url')} className={inputClass} /></FormField><FormActions pending={save.isPending} onClose={onClose} saveLabel="Ajukan" /></form></Dialog>
}
