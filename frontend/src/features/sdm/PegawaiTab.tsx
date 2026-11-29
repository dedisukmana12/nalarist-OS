import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Pencil, Plus, RefreshCw, Trash2, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, CardHeader, Dialog, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { FormActions, FormField } from '../master/MasterShared'
import { SdmError, selectClass } from './SdmShared'
import type { Pegawai } from './types'

const Schema = z.object({
  nama_lengkap: z.string().trim().min(2, 'Nama minimal 2 karakter'), jenis_ptk: z.enum(['guru', 'tendik']), id_guru: z.number().int().nonnegative(),
  nip: z.string().trim(), nuptk_pegid: z.string().trim(), jabatan: z.string().trim(), unit_kerja: z.string().trim(),
  status_kepegawaian: z.string(), pangkat_golongan: z.string().trim(), pendidikan_terakhir: z.string().trim(), sertifikasi: z.enum(['sudah', 'belum']),
  tmt_kerja: z.string(), no_hp: z.string().trim(), email: z.union([z.string().email('Email tidak valid'), z.literal('')]), status_aktif: z.number(),
})
type Form = z.infer<typeof Schema>
const defaults: Form = { nama_lengkap: '', jenis_ptk: 'guru', id_guru: 0, nip: '', nuptk_pegid: '', jabatan: '', unit_kerja: '', status_kepegawaian: 'GTY', pangkat_golongan: '', pendidikan_terakhir: 'S1', sertifikasi: 'belum', tmt_kerja: '', no_hp: '', email: '', status_aktif: 1 }

export default function PegawaiTab() {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [open, setOpen] = useState(false)
  const [editing, setEditing] = useState<Pegawai | null>(null)
  const [deleting, setDeleting] = useState<Pegawai | null>(null)
  const query = useQuery({ queryKey: ['sdm-pegawai'], queryFn: async () => (await apiFetch<{ items: Pegawai[] }>('/sdm/pegawai')).data.items })
  const remove = useMutation({ mutationFn: (row: Pegawai) => apiFetch('/sdm/pegawai/delete', { method: 'POST', body: { id: row.id } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-pegawai'] }); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const sync = useMutation({ mutationFn: () => apiFetch('/sdm/sync-guru', { method: 'POST', body: { sync: 1 } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-pegawai'] }); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <Card><CardHeader className="flex flex-wrap items-center justify-between gap-2"><span className="flex items-center gap-2"><Users size={16} /> Profil Pegawai</span><div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => sync.mutate()} disabled={sync.isPending}><RefreshCw size={13} /> Sinkronkan Guru</Button><Button size="sm" onClick={() => { setEditing(null); setOpen(true) }}><Plus size={13} /> Tambah Pegawai</Button></div></CardHeader><SdmError error={query.error} />
    <DataTable<Pegawai> rows={query.data ?? []} getRowKey={(row) => row.id} loading={query.isLoading} emptyTitle="Belum ada pegawai" columns={[
      { key: 'nama', header: 'Pegawai', render: (row) => <div><strong>{row.nama_lengkap}</strong><div className="text-xs text-[var(--muted)]">{row.nip || row.nuptk_pegid || '-'}</div></div> },
      { key: 'jenis', header: 'Jenis', render: (row) => <Badge tone="info">{row.jenis_ptk}</Badge> }, { key: 'jabatan', header: 'Jabatan / Unit', render: (row) => <div className="text-xs">{row.jabatan || '-'}<br />{row.unit_kerja || '-'}</div> },
      { key: 'status', header: 'Status', render: (row) => <Badge tone={row.status_aktif ? 'success' : 'neutral'}>{row.status_aktif ? 'Aktif' : 'Nonaktif'}</Badge> },
      { key: 'aksi', header: 'Aksi', render: (row) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => { setEditing(row); setOpen(true) }}><Pencil size={12} /></Button><Button size="sm" variant="danger" onClick={() => setDeleting(row)}><Trash2 size={12} /></Button></div> },
    ]} />
    <PegawaiDialog open={open} onClose={() => { setOpen(false); setEditing(null) }} pegawai={editing} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Profil Pegawai?" description="Pegawai dengan riwayat presensi/cuti/PKG tidak dapat dihapus permanen." confirmLabel="Hapus" loading={remove.isPending} />
  </Card>
}

function PegawaiDialog({ open, onClose, pegawai }: { open: boolean; onClose: () => void; pegawai: Pegawai | null }) {
  const qc = useQueryClient(); const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<Form>({ resolver: zodResolver(Schema), defaultValues: defaults })
  useEffect(() => { if (open) reset(pegawai ? { nama_lengkap: pegawai.nama_lengkap, jenis_ptk: pegawai.jenis_ptk, id_guru: pegawai.id_guru ?? 0, nip: pegawai.nip ?? '', nuptk_pegid: pegawai.nuptk_pegid ?? '', jabatan: pegawai.jabatan ?? '', unit_kerja: pegawai.unit_kerja ?? '', status_kepegawaian: pegawai.status_kepegawaian ?? 'GTY', pangkat_golongan: pegawai.pangkat_golongan ?? '', pendidikan_terakhir: pegawai.pendidikan_terakhir ?? 'S1', sertifikasi: (pegawai.sertifikasi as 'sudah' | 'belum') ?? 'belum', tmt_kerja: pegawai.tmt_kerja ?? '', no_hp: pegawai.no_hp ?? '', email: pegawai.email ?? '', status_aktif: pegawai.status_aktif } : defaults) }, [open, pegawai, reset])
  const save = useMutation({ mutationFn: (values: Form) => apiFetch('/sdm/pegawai/save', { method: 'POST', body: { ...values, id: pegawai?.id ?? 0 } }), onSuccess: (response) => { qc.invalidateQueries({ queryKey: ['sdm-pegawai'] }); toast(response.message, 'success'); onClose() }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title={pegawai ? 'Edit Profil Pegawai' : 'Tambah Profil Pegawai'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3"><div className="grid gap-3 sm:grid-cols-3"><FormField label="Nama Lengkap" error={errors.nama_lengkap?.message}><Input {...register('nama_lengkap')} /></FormField><FormField label="Jenis"><select {...register('jenis_ptk')} className={selectClass}><option value="guru">Guru</option><option value="tendik">Tendik</option></select></FormField><FormField label="ID Guru"><Input type="number" {...register('id_guru', { valueAsNumber: true })} /></FormField></div><div className="grid gap-3 sm:grid-cols-3"><FormField label="NIP"><Input {...register('nip')} /></FormField><FormField label="NUPTK / PegID"><Input {...register('nuptk_pegid')} /></FormField><FormField label="Status Kepegawaian"><select {...register('status_kepegawaian')} className={selectClass}>{['PNS', 'PPPK', 'GTY', 'GTT', 'PTY', 'PTT'].map((v) => <option key={v}>{v}</option>)}</select></FormField></div><div className="grid gap-3 sm:grid-cols-3"><FormField label="Jabatan"><Input {...register('jabatan')} /></FormField><FormField label="Unit Kerja"><Input {...register('unit_kerja')} /></FormField><FormField label="Pangkat / Golongan"><Input {...register('pangkat_golongan')} /></FormField><FormField label="Pendidikan"><Input {...register('pendidikan_terakhir')} /></FormField><FormField label="Sertifikasi"><select {...register('sertifikasi')} className={selectClass}><option value="sudah">Sudah</option><option value="belum">Belum</option></select></FormField><FormField label="TMT Kerja"><Input type="date" {...register('tmt_kerja')} /></FormField><FormField label="No. HP"><Input {...register('no_hp')} /></FormField><FormField label="Email" error={errors.email?.message}><Input type="email" {...register('email')} /></FormField><FormField label="Status"><select {...register('status_aktif', { valueAsNumber: true })} className={selectClass}><option value={1}>Aktif</option><option value={0}>Nonaktif</option></select></FormField></div><FormActions pending={save.isPending} onClose={onClose} /></form></Dialog>
}
