import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Award, Plus, Trash2 } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input, Textarea } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField } from '../master/MasterShared'
import { SdmError, selectClass } from './SdmShared'
import type { ListData, PkgRow, SdmOptions } from './types'

const Schema = z.object({ id_pegawai: z.number().int().positive(), kategori: z.enum(['pkg_skp', 'diklat_pkb']), tahun: z.number().int().min(2000), judul: z.string().trim().min(3), penyelenggara: z.string(), jp_diklat: z.number().nonnegative(), skor_pkg: z.number().min(0).max(100), predikat: z.string(), bukti_url: z.string(), catatan: z.string() })
type Form = z.infer<typeof Schema>
const defaults: Form = { id_pegawai: 0, kategori: 'pkg_skp', tahun: new Date().getFullYear(), judul: '', penyelenggara: '', jp_diklat: 0, skor_pkg: 0, predikat: '', bukti_url: '', catatan: '' }

export default function PkgTab() {
  const qc = useQueryClient(); const { toast } = useToast()
  const [open, setOpen] = useState(false); const [deleting, setDeleting] = useState<PkgRow | null>(null)
  const query = useQuery({ queryKey: ['sdm-pkg'], queryFn: async () => (await apiFetch<ListData<PkgRow>>('/sdm/pkg')).data })
  const options = useQuery({ queryKey: ['sdm-options'], queryFn: async () => (await apiFetch<SdmOptions>('/sdm/options')).data, enabled: query.data?.can_manage === true })
  const remove = useMutation({ mutationFn: (row: PkgRow) => apiFetch('/sdm/pkg/delete', { method: 'POST', body: { id: row.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-pkg'] }); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <Card><CardHeader className="flex items-center justify-between"><span className="flex items-center gap-2"><Award size={16} /> PKG & Diklat</span>{query.data?.can_manage && <Button size="sm" onClick={() => setOpen(true)}><Plus size={13} /> Tambah Catatan</Button>}</CardHeader><SdmError error={query.error} /><DataTable<PkgRow> rows={query.data?.items ?? []} getRowKey={(row) => row.id} loading={query.isLoading} emptyTitle="Belum ada catatan PKG/diklat" columns={[
    { key: 'pegawai', header: 'Pegawai', render: (row) => row.nama_lengkap }, { key: 'kategori', header: 'Kategori', render: (row) => <Badge tone="info">{row.kategori}</Badge> }, { key: 'judul', header: 'Judul', render: (row) => <div><strong>{row.judul}</strong><div className="text-xs text-[var(--muted)]">{row.penyelenggara || '-'}</div></div> }, { key: 'tahun', header: 'Tahun', render: (row) => row.tahun }, { key: 'jp', header: 'JP', render: (row) => row.jp_diklat }, { key: 'skor', header: 'Skor / Predikat', render: (row) => `${row.skor_pkg ?? '-'} / ${row.predikat || '-'}` },
    ...(query.data?.can_manage ? [{ key: 'aksi', header: 'Aksi', render: (row: PkgRow) => <Button size="sm" variant="danger" onClick={() => setDeleting(row)}><Trash2 size={12} /></Button> }] : []),
  ]} /><PkgDialog open={open} onClose={() => setOpen(false)} options={options.data} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Catatan PKG/Diklat?" description="Catatan akan dihapus permanen." confirmLabel="Hapus" loading={remove.isPending} />
  </Card>
}

function PkgDialog({ open, onClose, options }: { open: boolean; onClose: () => void; options?: SdmOptions }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<Form>({ resolver: zodResolver(Schema), defaultValues: defaults })
  useEffect(() => { if (open) reset(defaults) }, [open, reset])
  const save = useMutation({ mutationFn: (values: Form) => apiFetch('/sdm/pkg/save', { method: 'POST', body: values }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-pkg'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title="Catatan PKG / Diklat"><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3"><div className="grid gap-3 sm:grid-cols-3"><FormField label="Pegawai"><select {...register('id_pegawai', { valueAsNumber: true })} className={selectClass}><option value={0}>Pilih pegawai</option>{options?.pegawai.map((item) => <option key={item.id} value={item.id}>{item.nama_lengkap}</option>)}</select></FormField><FormField label="Kategori"><select {...register('kategori')} className={selectClass}><option value="pkg_skp">PKG / SKP</option><option value="diklat_pkb">Diklat PKB</option></select></FormField><FormField label="Tahun"><Input type="number" {...register('tahun', { valueAsNumber: true })} /></FormField></div><FormField label="Judul" error={errors.judul?.message}><Input {...register('judul')} /></FormField><div className="grid gap-3 sm:grid-cols-3"><FormField label="Penyelenggara"><Input {...register('penyelenggara')} /></FormField><FormField label="JP Diklat"><Input type="number" {...register('jp_diklat', { valueAsNumber: true })} /></FormField><FormField label="Skor PKG"><Input type="number" step="0.01" {...register('skor_pkg', { valueAsNumber: true })} /></FormField><FormField label="Predikat"><Input {...register('predikat')} /></FormField><FormField label="URL Bukti"><Input {...register('bukti_url')} /></FormField></div><FormField label="Catatan"><Textarea {...register('catatan')} rows={2} /></FormField><FormActions pending={save.isPending} onClose={onClose} /></form></Dialog>
}
