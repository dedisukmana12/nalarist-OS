import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BriefcaseBusiness, Pencil, Plus, Trash2, Upload } from 'lucide-react'
import { apiFetch, apiUpload } from '../../lib/api-client'
import { Badge, Button, Card, Dialog, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { ApiRowError, buildPagination, FormActions, FormField, invalidateMaster, MasterControls, selectClass, useDebounced, useMasterList } from './MasterShared'
import type { GuruDetail, GuruRow, JabatanRow } from './types'
import { positionLabels } from './types'
import SmartImportPanel from './SmartImportPanel'

const GuruSchema = z.object({
  nama_guru: z.string().trim().min(2, 'Nama guru minimal 2 karakter'), nip: z.string().trim().min(1, 'NIP wajib diisi'),
  kode_guru: z.string().trim().max(6), nuptk: z.string().trim().max(20), username: z.string().trim().max(50),
  email: z.union([z.string().email('Email tidak valid'), z.literal('')]), no_hp: z.string().trim().max(13),
  tempat_lahir: z.string().trim().max(30), tgl_lahir: z.string(), jenis_kelamin: z.string(), agama: z.string().trim().max(10),
  alamat_jalan: z.string().trim().max(255), rt_rw: z.string().trim().max(8), kelurahan: z.string().trim().max(50),
  kecamatan: z.string().trim().max(30), kabupaten: z.string().trim().max(30), provinsi: z.string().trim().max(30),
  kode_pos: z.number().int().nonnegative(), no_ktp: z.string().trim().max(16), dusun: z.string().trim().max(50),
  kewarganegaraan: z.string().trim().max(10), jenis_ptk: z.string().trim().max(50), tgs_tambahan: z.string().trim().max(50),
  tmt: z.string(), keahlian_isyarat: z.string().trim().max(10), npwp: z.string().trim().max(16),
  status_pegawai: z.string().trim().max(50), status_aktif: z.number(), status_nikah: z.string().trim().max(20),
})
type GuruForm = z.infer<typeof GuruSchema>
interface KelasList { items: Array<{ id_kelas: number; nama_kelas: string }> }

export default function TeacherTab({ canManage }: { canManage: boolean }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [search, setSearch] = useState('')
  const debounced = useDebounced(search)
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(20)
  const [importOpen, setImportOpen] = useState(false)
  const [dialogOpen, setDialogOpen] = useState(false)
  const [editing, setEditing] = useState<GuruRow | null>(null)
  const [assignmentsFor, setAssignmentsFor] = useState<GuruRow | null>(null)
  const [deleting, setDeleting] = useState<GuruRow | null>(null)
  const list = useMasterList<GuruRow>('/master/guru', { page, per_page: perPage, search: debounced })
  const remove = useMutation({ mutationFn: (row: GuruRow) => apiFetch('/master/guru/delete', { method: 'POST', body: { id_guru: row.id_guru } }), onSuccess: (response) => { invalidateMaster(qc); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const columns = [
    { key: 'nama', header: 'Guru', render: (row: GuruRow) => <div className="font-bold">{row.nama_guru}<div className="text-xs font-normal text-[var(--muted)]">{row.kode_guru || '-'} • {row.username || '-'}</div></div> },
    { key: 'nip', header: 'NIP / NUPTK', render: (row: GuruRow) => <span className="text-xs">{row.nip || '-'}<br />{row.nuptk || '-'}</span> },
    { key: 'kontak', header: 'Kontak', render: (row: GuruRow) => <span className="text-xs">{row.email || '-'}<br />{row.no_hp || '-'}</span> },
    { key: 'jabatan', header: 'Tugas / Jabatan', render: (row: GuruRow) => <div className="flex flex-wrap gap-1">{row.jabatan_labels.length ? row.jabatan_labels.map((label) => <Badge key={label} tone="info">{label}</Badge>) : <span className="text-xs text-[var(--muted)]">Belum ditetapkan</span>}</div> },
    { key: 'status', header: 'Status', render: (row: GuruRow) => <Badge tone={['1', 'aktif'].includes(String(row.status_aktif).toLowerCase()) ? 'success' : 'neutral'}>{row.status_pegawai || 'Guru'}</Badge> },
    ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: GuruRow) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => setAssignmentsFor(row)}><BriefcaseBusiness size={12} /> Tugas</Button><Button size="sm" variant="outline" onClick={() => { setEditing(row); setDialogOpen(true) }} aria-label="Edit guru"><Pencil size={12} /></Button><Button size="sm" variant="danger" disabled={row.jabatan_ids.length > 0} onClick={() => setDeleting(row)} aria-label="Hapus guru"><Trash2 size={12} /></Button></div> }] : []),
  ]
  return <div className="space-y-4"><Card>
    <div className="flex items-center justify-between border-b border-[var(--border)] p-3"><div><div className="text-sm font-bold">Dewan Guru</div><div className="text-xs text-[var(--muted)]">Profil, foto, dan agregasi tugas/jabatan aktif</div></div><div className="flex flex-wrap items-center gap-2">{canManage && <><Button size="sm" variant="outline" onClick={() => setImportOpen(true)}><Upload size={13} /> Import Dapodik / EMIS</Button><Button size="sm" onClick={() => { setEditing(null); setDialogOpen(true) }}><Plus size={14} /> Tambah Guru</Button></>}</div></div>
    <MasterControls search={search} onSearch={(value) => { setSearch(value); setPage(1) }} perPage={perPage} onPerPage={(value) => { setPerPage(value); setPage(1) }} onRefresh={() => list.refetch()} loading={list.isFetching} />
    <DataTable<GuruRow> rows={list.data?.data.items ?? []} columns={columns} getRowKey={(row) => row.id_guru} loading={list.isLoading} emptyTitle="Belum ada data guru" pagination={buildPagination(list.data?.meta, page, setPage, list.isFetching)} />
    {list.error && <div className="p-4 text-sm text-red-600">{(list.error as Error).message}</div>}
    <GuruDialog open={dialogOpen} onClose={() => { setDialogOpen(false); setEditing(null) }} guruId={editing?.id_guru ?? 0} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Profil Guru?" description="Hapus seluruh tugas/jabatan guru terlebih dahulu. Akun login tidak dihapus." confirmLabel="Hapus" loading={remove.isPending} />
    {assignmentsFor && <AssignmentDialog open onClose={() => setAssignmentsFor(null)} guru={assignmentsFor} />}
  </Card><Dialog open={importOpen} onClose={() => setImportOpen(false)} wide title="Import Dapodik / EMIS — Guru"><SmartImportPanel entity="guru" canManage={canManage} /></Dialog></div>
}

function GuruDialog({ open, onClose, guruId }: { open: boolean; onClose: () => void; guruId: number }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [photo, setPhoto] = useState<File | null>(null)
  const detail = useQuery({ queryKey: ['master-detail', 'guru', guruId], queryFn: async () => (await apiFetch<GuruDetail>(`/master/detail/guru?id_guru=${guruId}`)).data, enabled: open && guruId > 0 })
  const defaults: GuruForm = { nama_guru: '', nip: '', kode_guru: '', nuptk: '', username: '', email: '', no_hp: '', tempat_lahir: '', tgl_lahir: '', jenis_kelamin: 'L', agama: '', alamat_jalan: '', rt_rw: '', kelurahan: '', kecamatan: '', kabupaten: '', provinsi: '', kode_pos: 0, no_ktp: '', dusun: '', kewarganegaraan: '', jenis_ptk: '', tgs_tambahan: '', tmt: '', keahlian_isyarat: '', npwp: '', status_pegawai: 'Guru', status_aktif: 1, status_nikah: '' }
  const { register, handleSubmit, reset, formState: { errors } } = useForm<GuruForm>({ resolver: zodResolver(GuruSchema), defaultValues: defaults })
  useEffect(() => {
    if (!open) return
    const row = detail.data
    reset(row ? { nama_guru: row.nama_guru, nip: row.nip, kode_guru: row.kode_guru ?? '', nuptk: row.nuptk ?? '', username: row.username ?? '', email: row.email ?? '', no_hp: row.no_hp ?? '', tempat_lahir: row.tempat_lahir ?? '', tgl_lahir: row.tgl_lahir ?? '', jenis_kelamin: row.jenis_kelamin ?? 'L', agama: row.agama ?? '', alamat_jalan: row.alamat_jalan ?? '', rt_rw: row.rt_rw ?? '', kelurahan: row.kelurahan ?? '', kecamatan: row.kecamatan ?? '', kabupaten: row.kabupaten ?? '', provinsi: row.provinsi ?? '', kode_pos: row.kode_pos ?? 0, no_ktp: row.no_ktp ?? '', dusun: row.dusun ?? '', kewarganegaraan: row.kewarganegaraan ?? '', jenis_ptk: row.jenis_ptk ?? '', tgs_tambahan: row.tgs_tambahan ?? '', tmt: row.tmt ?? '', keahlian_isyarat: row.keahlian_isyarat ?? '', npwp: row.npwp ?? '', status_pegawai: row.status_pegawai ?? '', status_aktif: ['1', 'aktif'].includes(String(row.status_aktif).toLowerCase()) ? 1 : 0, status_nikah: row.status_nikah ?? '' } : defaults)
    setPhoto(null)
  }, [open, detail.data, reset])
  const save = useMutation({
    mutationFn: (values: GuruForm) => {
      const form = new FormData()
      Object.entries(values).forEach(([key, value]) => form.append(key, String(value)))
      if (guruId > 0) form.append('id_guru', String(guruId))
      if (photo) form.append('foto', photo)
      return apiUpload('/master/guru/save', form)
    },
    onSuccess: (response) => { invalidateMaster(qc); toast(response.message, 'success'); onClose() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} wide title={guruId ? 'Edit Profil Guru' : 'Tambah Profil Guru'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-4">
    <div className="grid gap-3 sm:grid-cols-3"><FormField label="Nama Guru" error={errors.nama_guru?.message}><Input {...register('nama_guru')} /></FormField><FormField label="NIP" error={errors.nip?.message}><Input {...register('nip')} maxLength={30} /></FormField><FormField label="NUPTK" error={errors.nuptk?.message}><Input {...register('nuptk')} maxLength={20} /></FormField></div>
    <div className="grid gap-3 sm:grid-cols-4"><FormField label="Kode Guru"><Input {...register('kode_guru')} maxLength={6} /></FormField><FormField label="Username"><Input {...register('username')} /></FormField><FormField label="Email" error={errors.email?.message}><Input type="email" {...register('email')} /></FormField><FormField label="No. HP"><Input {...register('no_hp')} maxLength={13} /></FormField></div>
    <div className="grid gap-3 sm:grid-cols-4"><FormField label="Tempat Lahir"><Input {...register('tempat_lahir')} /></FormField><FormField label="Tanggal Lahir"><Input type="date" {...register('tgl_lahir')} /></FormField><FormField label="Jenis Kelamin"><select {...register('jenis_kelamin')} className={selectClass}><option value="L">Laki-laki</option><option value="P">Perempuan</option></select></FormField><FormField label="Agama"><Input {...register('agama')} /></FormField></div>
    <FormField label="Alamat Jalan"><Input {...register('alamat_jalan')} /></FormField>
    <div className="grid gap-3 sm:grid-cols-6"><FormField label="RT/RW"><Input {...register('rt_rw')} /></FormField><FormField label="Dusun"><Input {...register('dusun')} /></FormField><FormField label="Kelurahan"><Input {...register('kelurahan')} /></FormField><FormField label="Kecamatan"><Input {...register('kecamatan')} /></FormField><FormField label="Kabupaten"><Input {...register('kabupaten')} /></FormField><FormField label="Provinsi"><Input {...register('provinsi')} /></FormField></div>
    <div className="grid gap-3 sm:grid-cols-4"><FormField label="Kode Pos"><Input type="number" {...register('kode_pos', { valueAsNumber: true })} /></FormField><FormField label="No. KTP"><Input {...register('no_ktp')} maxLength={16} /></FormField><FormField label="Kewarganegaraan"><Input {...register('kewarganegaraan')} /></FormField><FormField label="Jenis PTK"><Input {...register('jenis_ptk')} /></FormField><FormField label="Tugas Tambahan"><Input {...register('tgs_tambahan')} /></FormField><FormField label="TMT"><Input type="date" {...register('tmt')} /></FormField><FormField label="Keahlian Isyarat"><Input {...register('keahlian_isyarat')} /></FormField><FormField label="NPWP"><Input {...register('npwp')} maxLength={16} /></FormField></div>
    <div className="grid gap-3 sm:grid-cols-3"><FormField label="Status Pegawai"><Input {...register('status_pegawai')} /></FormField><FormField label="Status Aktif"><select {...register('status_aktif', { valueAsNumber: true })} className={selectClass}><option value={1}>Aktif</option><option value={0}>Nonaktif</option></select></FormField><FormField label="Status Pernikahan"><Input {...register('status_nikah')} /></FormField></div>
    <div className="rounded-lg border border-[var(--border)] p-3"><div className="text-xs font-bold">Foto Guru</div><div className="mt-2 flex flex-wrap items-center gap-3">{detail.data?.foto && <img src={`/${detail.data.foto}`} alt="Foto guru" className="h-16 w-16 rounded-full object-cover" />}<input type="file" accept="image/jpeg,image/png,image/webp" onChange={(event) => setPhoto(event.target.files?.[0] ?? null)} className="text-xs" /><span className="text-xs text-[var(--muted)]">JPG/PNG/WEBP, maksimal 2 MB.</span></div></div>
    <ApiRowError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} />
  </form></Dialog>
}

function AssignmentDialog({ open, onClose, guru }: { open: boolean; onClose: () => void; guru: GuruRow }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [position, setPosition] = useState(5)
  const [classId, setClassId] = useState(0)
  const [deleting, setDeleting] = useState<JabatanRow | null>(null)
  const detail = useQuery({ queryKey: ['master-detail', 'guru', guru.id_guru], queryFn: async () => (await apiFetch<GuruDetail>(`/master/detail/guru?id_guru=${guru.id_guru}`)).data })
  const classes = useMasterList<KelasList['items'][number]>('/master/kelas', { per_page: 100 })
  const add = useMutation({ mutationFn: () => apiFetch('/master/guru/jabatan/save', { method: 'POST', body: { id_guru: guru.id_guru, id_jabatan: position, id_kelas: position === 4 ? classId : 0 } }), onSuccess: (response) => { invalidateMaster(qc); toast(response.message, 'success'); setClassId(0) }, onError: (error: Error) => toast(error.message, 'error') })
  const remove = useMutation({ mutationFn: (row: JabatanRow) => apiFetch('/master/guru/jabatan/delete', { method: 'POST', body: { id_jabatan_guru: row.id_jabatan_guru } }), onSuccess: (response) => { invalidateMaster(qc); setDeleting(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  return <Dialog open={open} onClose={onClose} wide title={`Tugas / Jabatan — ${guru.nama_guru}`}><div className="space-y-4">
    <div className="rounded-lg border border-teal-nos/30 bg-teal-nos/5 p-3 text-xs">Setiap baris disimpan secara terpisah. Menambah tugas baru tidak akan menghapus jabatan lain, dan policy membaca agregasi seluruh jabatan aktif.</div>
    <div className="flex flex-wrap items-end gap-2"><FormField label="Jabatan / Tugas" className="min-w-[220px] flex-1"><select value={position} onChange={(event) => setPosition(Number(event.target.value))} className={selectClass}>{Object.entries(positionLabels).map(([id, label]) => <option key={id} value={id}>{label}</option>)}</select></FormField>{position === 4 && <FormField label="Kelas" className="min-w-[200px]"><select value={classId} onChange={(event) => setClassId(Number(event.target.value))} className={selectClass}><option value={0}>Pilih kelas</option>{classes.data?.data.items.map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField>}<Button size="sm" disabled={add.isPending || (position === 4 && !classId)} onClick={() => add.mutate()}><Plus size={13} /> Tambah Tugas</Button></div>
    <div className="space-y-2">{detail.isLoading ? <div className="text-sm text-[var(--muted)]">Memuat jabatan…</div> : detail.data?.jabatan.length === 0 ? <div className="rounded-lg border border-[var(--border)] p-6 text-center text-sm text-[var(--muted)]">Belum ada jabatan aktif.</div> : detail.data?.jabatan.map((row) => <div key={row.id_jabatan_guru} className="flex flex-wrap items-center justify-between gap-2 rounded-lg border border-[var(--border)] p-3"><div><div className="text-sm font-bold">{detail.data?.jabatan_options[row.id_jabatan] ?? `Jabatan ${row.id_jabatan}`}</div><div className="text-xs text-[var(--muted)]">{row.id_kelas ? `Kelas ID ${row.id_kelas}` : 'Tugas struktural / mapel'}</div></div><Button size="sm" variant="danger" onClick={() => setDeleting(row)}><Trash2 size={12} /> Hapus Tugas</Button></div>)}</div>
    <ApiRowError error={add.error} /><ApiRowError error={detail.error} />
  </div><ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Tugas / Jabatan?" description="Hanya baris tugas ini yang dihapus; jabatan lain tetap tersimpan." confirmLabel="Hapus Tugas" loading={remove.isPending} /></Dialog>
}
