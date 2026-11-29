import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus, Trash2, UserRoundCog } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Textarea } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField } from '../master/MasterShared'
import { SdmError, selectClass } from './SdmShared'
import type { ListData, SdmOptions, SubstitusiRow } from './types'

const Schema = z.object({ tanggal: z.string().min(1), id_kelas: z.number().int().positive(), id_mapel: z.number().int().positive(), jam_ke: z.string().min(1), id_guru_berhalangan: z.number().int().positive(), id_guru_pengganti: z.number().int().positive(), alasan: z.string(), materi_penugasan: z.string() })
type Form = z.infer<typeof Schema>
const defaults: Form = { tanggal: new Date().toISOString().slice(0, 10), id_kelas: 0, id_mapel: 0, jam_ke: '1-2', id_guru_berhalangan: 0, id_guru_pengganti: 0, alasan: '', materi_penugasan: '' }

export default function SubstitusiTab() {
  const qc = useQueryClient(); const { toast } = useToast()
  const [open, setOpen] = useState(false); const [deleting, setDeleting] = useState<SubstitusiRow | null>(null)
  const query = useQuery({ queryKey: ['sdm-substitusi'], queryFn: async () => (await apiFetch<ListData<SubstitusiRow>>('/sdm/substitusi')).data })
  const options = useQuery({ queryKey: ['sdm-options'], queryFn: async () => (await apiFetch<SdmOptions>('/sdm/options')).data, enabled: query.data?.can_manage === true })
  const remove = useMutation({ mutationFn: (row: SubstitusiRow) => apiFetch('/sdm/substitusi/delete', { method: 'POST', body: { id: row.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-substitusi'] }); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const status = useMutation({ mutationFn: (row: SubstitusiRow) => apiFetch('/sdm/substitusi/update', { method: 'POST', body: { id: row.id, status: row.status === 'terlaksana' ? 'terjadwal' : 'terlaksana' } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-substitusi'] }); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <Card><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><UserRoundCog size={16} /> Substitusi & Piket</span>{query.data?.can_manage && <Button size="sm" onClick={() => setOpen(true)}><Plus size={13} /> Atur Substitusi</Button>}</CardHeader><SdmError error={query.error} /><DataTable<SubstitusiRow> rows={query.data?.items ?? []} getRowKey={(row) => row.id} loading={query.isLoading} emptyTitle="Belum ada jadwal substitusi" columns={[
    { key: 'tanggal', header: 'Tanggal', render: (row) => row.tanggal }, { key: 'kelas', header: 'Kelas / Mapel', render: (row) => <div><strong>{row.nama_kelas}</strong><div className="text-xs text-[var(--muted)]">{row.nama_mapel} • Jam {row.jam_ke}</div></div> },
    { key: 'guru', header: 'Guru', render: (row) => <div className="text-xs">{row.guru_berhalangan}<br />→ {row.guru_pengganti}</div> }, { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status === 'terlaksana' ? 'success' : row.status === 'batal' ? 'danger' : 'warning'}>{row.status}</Badge> },
    ...(query.data?.can_manage ? [{ key: 'aksi', header: 'Aksi', render: (row: SubstitusiRow) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => status.mutate(row)}>{row.status === 'terlaksana' ? 'Reset' : 'Terlaksana'}</Button><Button size="sm" variant="danger" onClick={() => setDeleting(row)}><Trash2 size={12} /></Button></div> }] : []),
  ]} /><SubstitusiDialog open={open} onClose={() => setOpen(false)} options={options.data} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Substitusi?" description="Jadwal piket guru pengganti akan dihapus." confirmLabel="Hapus" loading={remove.isPending} />
  </Card>
}

function SubstitusiDialog({ open, onClose, options }: { open: boolean; onClose: () => void; options?: SdmOptions }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<Form>({ resolver: zodResolver(Schema), defaultValues: defaults })
  useEffect(() => { if (open) reset(defaults) }, [open, reset])
  const save = useMutation({ mutationFn: (values: Form) => apiFetch('/sdm/substitusi/save', { method: 'POST', body: values }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-substitusi'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title="Atur Substitusi / Piket"><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3"><div className="grid gap-3 sm:grid-cols-2"><FormField label="Tanggal"><Input type="date" {...register('tanggal')} /></FormField><FormField label="Jam Ke"><Input {...register('jam_ke')} /></FormField><FormField label="Kelas"><select {...register('id_kelas', { valueAsNumber: true })} className={selectClass}><option value={0}>Pilih kelas</option>{options?.kelas.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField><FormField label="Mapel"><select {...register('id_mapel', { valueAsNumber: true })} className={selectClass}><option value={0}>Pilih mapel</option>{options?.mapel.map((item) => <option key={item.id_mapel} value={item.id_mapel}>{item.nama_mapel}</option>)}</select></FormField><FormField label="Guru Berhalangan"><select {...register('id_guru_berhalangan', { valueAsNumber: true })} className={selectClass}><option value={0}>Pilih guru</option>{options?.guru.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField><FormField label="Guru Pengganti"><select {...register('id_guru_pengganti', { valueAsNumber: true })} className={selectClass}><option value={0}>Pilih guru</option>{options?.guru.map((item) => <option key={item.id_guru} value={item.id_guru}>{item.nama_guru}</option>)}</select></FormField></div><FormField label="Alasan"><Input {...register('alasan')} /></FormField><FormField label="Materi Penugasan"><Textarea {...register('materi_penugasan')} rows={2} /></FormField><FormActions pending={save.isPending} onClose={onClose} /></form></Dialog>
}
