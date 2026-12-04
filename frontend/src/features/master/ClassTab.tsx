import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { ArrowRightLeft, Pencil, Plus, Trash2, UserMinus, Users } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Badge, Button, Card, Dialog, Input } from '../../components/ui/ui'
import { DataTable } from '../../components/ui/DataTable'
import { ConfirmDialog } from '../../components/ui/ConfirmDialog'
import { useToast } from '../../components/ui/Toast'
import { ApiRowError, buildPagination, FormActions, FormField, invalidateMaster, MasterControls, selectClass, useDebounced, useMasterList } from './MasterShared'
import type { AcademicRefs, ClassMember, KelasRow, StudentOption } from './types'

const KelasSchema = z.object({
  nama_kelas: z.string().trim().min(1, 'Nama kelas wajib diisi'), kode_kelas: z.string().trim().max(20),
  level_id: z.number().int().positive('Tingkat wajib dipilih'), jurusan_id: z.number().int().nonnegative(), guru_id: z.number().int().nonnegative(),
})
type KelasForm = z.infer<typeof KelasSchema>

export default function ClassTab({ canManage }: { canManage: boolean }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [search, setSearch] = useState('')
  const debounced = useDebounced(search)
  const [page, setPage] = useState(1)
  const [perPage, setPerPage] = useState(20)
  const [dialogOpen, setDialogOpen] = useState(false)
  const [editing, setEditing] = useState<KelasRow | null>(null)
  const [membersFor, setMembersFor] = useState<KelasRow | null>(null)
  const [promotionOpen, setPromotionOpen] = useState(false)
  const [deleting, setDeleting] = useState<KelasRow | null>(null)
  const refs = useQuery({ queryKey: ['master-refs', 'class'], queryFn: async () => (await apiFetch<AcademicRefs>('/master/akademik')).data })
  const list = useMasterList<KelasRow>('/master/kelas', { page, per_page: perPage, search: debounced })
  const remove = useMutation({
    mutationFn: (row: KelasRow) => apiFetch('/master/kelas/delete', { method: 'POST', body: { id_kelas: row.id_kelas } }),
    onSuccess: (response) => { invalidateMaster(qc); setDeleting(null); toast(response.message, 'success') },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  const columns = [
    { key: 'nama', header: 'Kelas / Rombel', render: (row: KelasRow) => <div><div className="font-bold">{row.nama_kelas}</div><div className="text-xs text-[var(--muted)]">{row.kode_kelas || '-'} • {row.nama_jurusan || 'Tanpa jurusan'}</div></div> },
    { key: 'level', header: 'Tingkat', render: (row: KelasRow) => <Badge tone="info">Tingkat {row.level_id}</Badge> },
    { key: 'wali', header: 'Wali Kelas', render: (row: KelasRow) => row.nama_wali || <span className="text-[var(--muted)]">Belum ditentukan</span> },
    { key: 'siswa', header: 'Anggota', render: (row: KelasRow) => <div className="flex flex-wrap items-center gap-1"><Badge tone={row.over_capacity ? 'danger' : row.total_siswa ? 'success' : 'neutral'}>{row.total_siswa}{row.max_capacity ? `/${row.max_capacity}` : ''} siswa</Badge>{row.over_capacity && <Badge tone="warning">Melebihi batas 26/2025</Badge>}</div> },
    ...(canManage ? [{ key: 'aksi', header: 'Aksi', render: (row: KelasRow) => <div className="flex justify-end gap-1.5"><Button size="sm" variant="outline" onClick={() => setMembersFor(row)}><Users size={12} /> Anggota</Button><Button size="sm" variant="outline" onClick={() => { setEditing(row); setDialogOpen(true) }} aria-label="Edit kelas"><Pencil size={12} /></Button><Button size="sm" variant="danger" disabled={row.total_siswa > 0} onClick={() => setDeleting(row)} aria-label="Hapus kelas"><Trash2 size={12} /></Button></div> }] : []),
  ]
  return <Card>
    <div className="flex items-center justify-between border-b border-[var(--border)] p-3"><div><div className="text-sm font-bold">Kelas / Rombel Periode Aktif</div><div className="text-xs text-[var(--muted)]">Penempatan siswa dan promosi rombel dalam satu periode</div></div>{canManage && <div className="flex gap-2"><Button size="sm" variant="outline" onClick={() => setPromotionOpen(true)}><ArrowRightLeft size={14} /> Promosi Antar Periode</Button><Button size="sm" onClick={() => { setEditing(null); setDialogOpen(true) }}><Plus size={14} /> Tambah Kelas</Button></div>}</div>
    <MasterControls search={search} onSearch={(value) => { setSearch(value); setPage(1) }} perPage={perPage} onPerPage={(value) => { setPerPage(value); setPage(1) }} onRefresh={() => list.refetch()} loading={list.isFetching} />
    {(list.data?.data.items ?? []).some((r) => r.over_capacity) && (
      <div className="mx-3 mt-2 rounded-lg border border-amber-500/40 bg-amber-500/10 px-3 py-2 text-xs text-amber-800 dark:text-amber-200">
        <strong>Peringatan Kapasitas Rombel (Permendikdasmen No. 26/2025):</strong> Terdapat rombel yang melebihi batas kuota ideal jenjang (PAUD 15, SD/MI 28, SMP/MTs 32, SMA/MA/SMK 36 siswa). Pertimbangkan pemecahan rombel agar rasio pembelajaran tetap optimal.
      </div>
    )}
    <DataTable<KelasRow> rows={list.data?.data.items ?? []} columns={columns} getRowKey={(row) => row.id_kelas} loading={list.isLoading} emptyTitle="Belum ada kelas pada periode aktif" pagination={buildPagination(list.data?.meta, page, setPage, list.isFetching)} />
    {list.error && <div className="p-4 text-sm text-red-600">{(list.error as Error).message}</div>}
    <KelasDialog open={dialogOpen} onClose={() => { setDialogOpen(false); setEditing(null) }} record={editing} refs={refs.data} />
    <ConfirmDialog open={Boolean(deleting)} onClose={() => setDeleting(null)} onConfirm={() => deleting && remove.mutate(deleting)} title="Hapus Kelas?" description="Kelas harus kosong sebelum dihapus." confirmLabel="Hapus" loading={remove.isPending} />
    {membersFor && <MembersDialog open onClose={() => setMembersFor(null)} kelas={membersFor} />}
    {promotionOpen && <PromotionDialog open onClose={() => setPromotionOpen(false)} />}
  </Card>
}

function PromotionDialog({ open, onClose }: { open: boolean; onClose: () => void }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [source, setSource] = useState(0)
  const [target, setTarget] = useState(0)
  const [selected, setSelected] = useState<number[]>([])
  const [confirming, setConfirming] = useState(false)
  const allClasses = useMasterList<KelasRow>('/master/kelas', { per_page: 100, all_periods: 1 })
  const activeClasses = useMasterList<KelasRow>('/master/kelas', { per_page: 100 })
  const members = useQuery({ queryKey: ['master-class-members', source], queryFn: async () => (await apiFetch<{ items: ClassMember[] }>(`/master/kelas/members?id_kelas=${source}&per_page=100`)).data.items, enabled: source > 0 })
  useEffect(() => { setSelected(members.data?.map((item) => item.id_siswa) ?? []) }, [source, members.data])
  const move = useMutation({ mutationFn: () => apiFetch('/master/kelas/promote', { method: 'POST', body: { source_id_kelas: source, target_id_kelas: target, siswa_ids: selected } }), onSuccess: (response) => { invalidateMaster(qc); setConfirming(false); setSelected([]); setTarget(0); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const sourceLabel = (row: KelasRow) => `${row.nama_kelas} — ${row.tahun ?? '-'} / ${row.nama_smt ?? '-'}`
  return <Dialog open={open} onClose={onClose} wide title="Promosi / Pindah Rombel Antar Periode"><div className="space-y-4">
    <p className="rounded-lg border border-teal-nos/30 bg-teal-nos/5 p-3 text-xs">Siswa diberangkatkan dari kelas asal ke kelas tujuan pada periode aktif. Riwayat keanggotaan pada periode asal tetap tersimpan.</p>
    <div className="grid gap-3 sm:grid-cols-2"><FormField label="Kelas Asal"><select value={source} onChange={(event) => { setSource(Number(event.target.value)); setSelected([]) }} className={selectClass}><option value={0}>Pilih kelas asal</option>{allClasses.data?.data.items.map((row) => <option key={row.id_kelas} value={row.id_kelas}>{sourceLabel(row)}</option>)}</select></FormField><FormField label="Kelas Tujuan (Periode Aktif)"><select value={target} onChange={(event) => setTarget(Number(event.target.value))} className={selectClass}><option value={0}>Pilih kelas tujuan</option>{activeClasses.data?.data.items.filter((row) => row.id_kelas !== source).map((row) => <option key={row.id_kelas} value={row.id_kelas}>{sourceLabel(row)}</option>)}</select></FormField></div>
    <div className="max-h-72 overflow-y-auto rounded-lg border border-[var(--border)]"><table><thead><tr><th>Pilih</th><th>NIS / NISN</th><th>Nama</th></tr></thead><tbody>{members.isLoading ? <tr><td colSpan={3} className="p-4">Memuat siswa…</td></tr> : members.data?.length === 0 ? <tr><td colSpan={3} className="p-6 text-center text-sm text-[var(--muted)]">Pilih kelas asal untuk melihat anggota.</td></tr> : members.data?.map((member) => <tr key={member.id_siswa}><td><input type="checkbox" checked={selected.includes(member.id_siswa)} onChange={(event) => setSelected((current) => event.target.checked ? [...current, member.id_siswa] : current.filter((id) => id !== member.id_siswa))} /></td><td className="text-xs">{member.nis} / {member.nisn}</td><td className="font-bold">{member.nama}</td></tr>)}</tbody></table></div>
    <div className="flex justify-end"><Button size="sm" disabled={!source || !target || selected.length === 0 || move.isPending} onClick={() => setConfirming(true)}><ArrowRightLeft size={13} /> Promosi {selected.length} Siswa</Button></div>
    <ApiRowError error={allClasses.error} /><ApiRowError error={members.error} /><ApiRowError error={move.error} />
  </div><ConfirmDialog open={confirming} onClose={() => setConfirming(false)} onConfirm={() => move.mutate()} title="Promosi Antar Periode?" description={`${selected.length} siswa akan didaftarkan ke kelas tujuan periode aktif.`} confirmLabel="Promosikan" loading={move.isPending} /></Dialog>
}

function KelasDialog({ open, onClose, record, refs }: { open: boolean; onClose: () => void; record: KelasRow | null; refs?: AcademicRefs }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<KelasForm>({ resolver: zodResolver(KelasSchema), defaultValues: { nama_kelas: '', kode_kelas: '', level_id: 0, jurusan_id: 0, guru_id: 0 } })
  useEffect(() => { if (open) reset({ nama_kelas: record?.nama_kelas ?? '', kode_kelas: record?.kode_kelas ?? '', level_id: record?.level_id ?? 0, jurusan_id: record?.jurusan_id ?? 0, guru_id: record?.guru_id ?? 0 }) }, [open, record, reset])
  const save = useMutation({
    mutationFn: (values: KelasForm) => apiFetch('/master/kelas/save', { method: 'POST', body: { ...values, id_kelas: record?.id_kelas ?? 0 } }),
    onSuccess: (response) => { invalidateMaster(qc); toast(response.message, 'success'); onClose() },
    onError: (error: Error) => toast(error.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title={record ? 'Edit Kelas / Rombel' : 'Tambah Kelas / Rombel'}><form onSubmit={handleSubmit((values) => save.mutate(values))} className="space-y-3">
    <div className="grid gap-3 sm:grid-cols-2"><FormField label="Nama Kelas" error={errors.nama_kelas?.message}><Input {...register('nama_kelas')} placeholder="VII-A" /></FormField><FormField label="Kode Kelas" error={errors.kode_kelas?.message}><Input {...register('kode_kelas')} maxLength={20} /></FormField></div>
    <div className="grid gap-3 sm:grid-cols-3"><FormField label="Tingkat" error={errors.level_id?.message}><select {...register('level_id', { valueAsNumber: true })} className={selectClass}><option value={0}>Pilih tingkat</option>{refs?.levels.map((level) => <option key={level.id_level} value={level.id_level}>Tingkat {level.level}</option>)}</select></FormField><FormField label="Jurusan"><select {...register('jurusan_id', { valueAsNumber: true })} className={selectClass}><option value={0}>Tanpa jurusan</option>{refs?.jurusan.map((item) => <option key={item.id_jurusan} value={item.id_jurusan}>{item.nama_jurusan}</option>)}</select></FormField><FormField label="Wali Kelas"><select {...register('guru_id', { valueAsNumber: true })} className={selectClass}><option value={0}>Belum ditentukan</option>{refs?.guru_options.map((guru) => <option key={guru.id_guru} value={guru.id_guru}>{guru.nama_guru}</option>)}</select></FormField></div>
    <p className="text-xs text-[var(--muted)]">Penetapan wali kelas menambah tugas Wali Kelas tanpa menghapus jabatan lain guru tersebut.</p>
    <ApiRowError error={save.error} /><FormActions pending={save.isPending} onClose={onClose} />
  </form></Dialog>
}

function MembersDialog({ open, onClose, kelas }: { open: boolean; onClose: () => void; kelas: KelasRow }) {
  const qc = useQueryClient()
  const { toast } = useToast()
  const [candidate, setCandidate] = useState(0)
  const [optionSearch, setOptionSearch] = useState('')
  const optionSearchDebounced = useDebounced(optionSearch)
  const [selected, setSelected] = useState<number[]>([])
  const [target, setTarget] = useState(0)
  const [removeMember, setRemoveMember] = useState<ClassMember | null>(null)
  const [promote, setPromote] = useState(false)
  const members = useQuery({ queryKey: ['master-class-members', kelas.id_kelas], queryFn: async () => (await apiFetch<{ items: ClassMember[] }>(`/master/kelas/members?id_kelas=${kelas.id_kelas}&per_page=100`)).data.items })
  const options = useMasterList<StudentOption>('/master/siswa/options', { id_kelas: kelas.id_kelas, per_page: 100, search: optionSearchDebounced })
  const classes = useMasterList<KelasRow>('/master/kelas', { per_page: 100 })
  useEffect(() => { if (members.data) setSelected(members.data.map((item) => item.id_siswa)) }, [members.data])

  const assign = useMutation({ mutationFn: () => apiFetch('/master/kelas/assign', { method: 'POST', body: { id_kelas: kelas.id_kelas, siswa_ids: [candidate] } }), onSuccess: (response) => { invalidateMaster(qc); setCandidate(0); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const remove = useMutation({ mutationFn: (member: ClassMember) => apiFetch('/master/kelas/remove', { method: 'POST', body: { id_kelas: kelas.id_kelas, id_siswa: member.id_siswa } }), onSuccess: (response) => { invalidateMaster(qc); setRemoveMember(null); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })
  const move = useMutation({ mutationFn: () => apiFetch('/master/kelas/promote', { method: 'POST', body: { source_id_kelas: kelas.id_kelas, target_id_kelas: target, siswa_ids: selected } }), onSuccess: (response) => { invalidateMaster(qc); setPromote(false); setTarget(0); toast(response.message, 'success') }, onError: (error: Error) => toast(error.message, 'error') })

  return <Dialog open={open} onClose={onClose} wide title={`Anggota ${kelas.nama_kelas}`}>
    <div className="space-y-4">
      <div className="rounded-lg border border-[var(--border)] p-3"><div className="mb-2 text-xs font-bold">Tambah / pindahkan siswa ke kelas ini</div><div className="flex flex-wrap gap-2"><Input value={optionSearch} onChange={(event) => { setOptionSearch(event.target.value); setCandidate(0) }} placeholder="Cari NIS atau nama…" className="min-w-[180px] flex-1" /><select value={candidate} onChange={(event) => setCandidate(Number(event.target.value))} className={`${selectClass} min-w-[240px] flex-1`}><option value={0}>Pilih siswa aktif…</option>{options.data?.data.items.map((item) => <option key={item.id_siswa} value={item.id_siswa}>{item.nis} — {item.nama}</option>)}</select><Button size="sm" disabled={!candidate || assign.isPending} onClick={() => assign.mutate()}><Plus size={13} /> Tempatkan</Button></div><ApiRowError error={options.error} /></div>
      <div className="overflow-x-auto rounded-lg border border-[var(--border)]"><table><thead><tr><th>Pilih</th><th>NIS / NISN</th><th>Nama</th><th>Aksi</th></tr></thead><tbody>{members.isLoading ? <tr><td colSpan={4} className="p-4">Memuat anggota…</td></tr> : members.data?.length === 0 ? <tr><td colSpan={4} className="p-6 text-center text-sm text-[var(--muted)]">Kelas belum memiliki anggota.</td></tr> : members.data?.map((member) => <tr key={member.id_siswa}><td><input type="checkbox" checked={selected.includes(member.id_siswa)} onChange={(event) => setSelected((current) => event.target.checked ? [...current, member.id_siswa] : current.filter((id) => id !== member.id_siswa))} /></td><td className="text-xs">{member.nis} / {member.nisn}</td><td className="font-bold">{member.nama}</td><td><Button size="sm" variant="danger" onClick={() => setRemoveMember(member)}><UserMinus size={12} /> Keluarkan</Button></td></tr>)}</tbody></table></div>
      <div className="flex flex-wrap items-end gap-2 rounded-lg border border-[var(--border)] p-3"><FormField label="Promosi / pindah siswa terpilih ke" className="min-w-[240px] flex-1"><select value={target} onChange={(event) => setTarget(Number(event.target.value))} className={selectClass}><option value={0}>Pilih kelas tujuan</option>{classes.data?.data.items.filter((item) => item.id_kelas !== kelas.id_kelas).map((item) => <option key={item.id_kelas} value={item.id_kelas}>{item.nama_kelas}</option>)}</select></FormField><Button size="sm" disabled={!target || selected.length === 0 || move.isPending} onClick={() => setPromote(true)}><ArrowRightLeft size={13} /> Promosi {selected.length} Siswa</Button></div>
      <ApiRowError error={members.error} /><ApiRowError error={move.error} />
    </div>
    <ConfirmDialog open={Boolean(removeMember)} onClose={() => setRemoveMember(null)} onConfirm={() => removeMember && remove.mutate(removeMember)} title="Keluarkan Siswa?" description={`${removeMember?.nama ?? ''} akan dikeluarkan dari ${kelas.nama_kelas}.`} confirmLabel="Keluarkan" loading={remove.isPending} />
    <ConfirmDialog open={promote} onClose={() => setPromote(false)} onConfirm={() => move.mutate()} title="Promosi / Pindah Rombel?" description={`${selected.length} siswa akan dipindahkan ke kelas tujuan pada periode aktif.`} confirmLabel="Pindahkan" loading={move.isPending} />
  </Dialog>
}
