import { useEffect, useState } from 'react'
import { useForm } from 'react-hook-form'
import { zodResolver } from '@hookform/resolvers/zod'
import { z } from 'zod'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { KeyRound, Link2, Unlink } from 'lucide-react'
import { apiFetch } from '../../lib/api-client'
import { Button, Dialog, EmptyState, Input, Textarea } from '../../components/ui/ui'
import { useToast } from '../../components/ui/Toast'

export interface GroupItem { id: number; name: string; description: string }
export interface ChildItem { id_siswa: number; nama: string; nis: string; hubungan: string; is_primary: number }
export interface UserRow {
  id: number; username: string; email: string; nama: string; first_name: string; last_name: string
  phone: string; company: string; active: number; created_on: string | null; last_login: string | null
  roles: GroupItem[]
  profiles: {
    guru: { id_guru: number; nama_guru: string; status_aktif: string | null } | null
    siswa: { id_siswa: number; nama: string; nis: string; id_kelas: number | null; nama_kelas: string | null } | null
    parent: { children_count: number; children: ChildItem[] } | null
    alumni: { id: number; nama_lengkap: string; tahun_lulus: string; is_verified: number; is_active: number } | null
  }
}
export interface StudentOption { id_siswa: number; nama: string; nis: string; nisn: string; id_kelas: number | null; nama_kelas: string | null }
export interface AlumniRow {
  id: number; id_siswa: number | null; nama_lengkap: string; no_hp: string; tahun_lulus: string
  status_kegiatan: string; instansi_kampus: string | null; jabatan_jurusan: string | null
  kota_domisili: string | null; negara_domisili: string | null; link_linkedin: string | null
  bio_singkat: string | null; is_verified: number; is_active: number; nama_siswa: string | null; nis: string | null
  account: { id: number; username: string; active: number } | null
}
export interface GenerateResult {
  type: 'guru' | 'siswa'
  summary: { requested: number; created: number; skipped: number; failed: number }
  accounts: Array<{ user_id: number; username: string; nama: string; temporary_password: string }>
  skipped: Array<{ id: number; reason: string }>
  failed: Array<{ id: number; reason: string }>
}

const inputClass = 'w-full rounded-lg border border-[var(--border)] bg-transparent px-3 py-2 text-sm outline-none focus:ring-2 focus:ring-teal-nos'

const userSchema = z.object({
  username: z.string().trim().min(3, 'Username minimal 3 karakter'),
  first_name: z.string().trim().min(2, 'Nama minimal 2 karakter'),
  last_name: z.string(), email: z.string().email('Format email tidak valid').or(z.literal('')),
  phone: z.string(), company: z.string(), password: z.string(), group_ids: z.array(z.number()).min(1, 'Pilih minimal satu role'),
})
type UserFormValues = z.infer<typeof userSchema>

export function UserFormDialog({ open, onClose, onSaved, user, groups }: {
  open: boolean; onClose: () => void; onSaved: () => void; user: UserRow | null; groups: GroupItem[]
}) {
  const { toast } = useToast()
  const { register, handleSubmit, reset, formState: { errors } } = useForm<UserFormValues>({
    resolver: zodResolver(userSchema),
    defaultValues: { username: '', first_name: '', last_name: '', email: '', phone: '', company: '', password: '', group_ids: [] },
  })
  useEffect(() => {
    if (!open) return
    reset(user ? {
      username: user.username, first_name: user.first_name, last_name: user.last_name, email: user.email,
      phone: user.phone, company: user.company, password: '', group_ids: user.roles.map((role) => role.id),
    } : { username: '', first_name: '', last_name: '', email: '', phone: '', company: '', password: '', group_ids: groups[0] ? [groups[0].id] : [] })
  }, [open, user, groups, reset])
  const mut = useMutation({
    mutationFn: (values: UserFormValues) => {
      const body = user ? { ...values, id: user.id, password: undefined } : { ...values, id: 0 }
      return apiFetch(user ? '/users/update' : '/users/create', { method: 'POST', body })
    },
    onSuccess: (res) => { toast(res.message, 'success'); reset(); onSaved(); onClose() },
    onError: (err: Error) => toast(err.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title={user ? `Edit Akun @${user.username}` : 'Buat Akun Pengguna'}>
    <form onSubmit={handleSubmit((values) => {
      if (!user && values.password.length < 6) { toast('Password minimal 6 karakter.', 'error'); return }
      mut.mutate(values)
    })} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
      <div className="grid gap-3 sm:grid-cols-2">
        <label className="space-y-1 text-xs font-semibold"><span>Username</span><Input {...register('username')} disabled={Boolean(user)} />{errors.username && <p className="text-xs text-red-600">{errors.username.message}</p>}</label>
        <label className="space-y-1 text-xs font-semibold"><span>Nama Depan</span><Input {...register('first_name')} />{errors.first_name && <p className="text-xs text-red-600">{errors.first_name.message}</p>}</label>
        <label className="space-y-1 text-xs font-semibold"><span>Nama Belakang</span><Input {...register('last_name')} /></label>
        <label className="space-y-1 text-xs font-semibold"><span>Email</span><Input type="email" {...register('email')} />{errors.email && <p className="text-xs text-red-600">{errors.email.message}</p>}</label>
        <label className="space-y-1 text-xs font-semibold"><span>Nomor HP</span><Input {...register('phone')} /></label>
        <label className="space-y-1 text-xs font-semibold"><span>Perusahaan / Unit</span><Input {...register('company')} /></label>
      </div>
      {!user && <label className="block space-y-1 text-xs font-semibold"><span>Password Awal</span><Input type="password" minLength={6} {...register('password')} /></label>}
      <div><div className="mb-1 text-xs font-semibold">Role / Group (multi-select)</div><div className="grid gap-2 sm:grid-cols-2">{groups.map((group) => <label key={group.id} className="flex items-start gap-2 rounded-lg border border-[var(--border)] p-2 text-xs"><input type="checkbox" value={group.id} {...register('group_ids', { valueAsNumber: true })} /><span><strong className="uppercase">{group.name}</strong><span className="block text-[var(--muted)]">{group.description}</span></span></label>)}</div>{errors.group_ids && <p className="text-xs text-red-600">{errors.group_ids.message}</p>}</div>
      <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={onClose}>Batal</Button><Button type="submit" disabled={mut.isPending}>{mut.isPending ? 'Menyimpan…' : user ? 'Simpan Perubahan' : 'Buat Akun'}</Button></div>
    </form>
  </Dialog>
}

const parentSchema = z.object({
  nama: z.string().trim().min(2, 'Nama minimal 2 karakter'),
  phone: z.string().min(9, 'Nomor HP minimal 9 digit'),
  password: z.string(),
  children: z.array(z.number()),
})
type ParentFormValues = z.infer<typeof parentSchema>

export function ParentDialog({ open, onClose, onChanged, user, onRequestUnlink }: {
  open: boolean; onClose: () => void; onChanged: () => void; user: UserRow | null
  onRequestUnlink: (user: UserRow, child: ChildItem) => void
}) {
  const { toast } = useToast(); const qc = useQueryClient()
  const [search, setSearch] = useState(''); const [selectedChild, setSelectedChild] = useState(0); const [relation, setRelation] = useState('wali')
  const studentsQ = useQuery({
    queryKey: ['user-student-options', search], enabled: open,
    queryFn: async () => (await apiFetch<{ items: StudentOption[] }>(`/users/student-options?search=${encodeURIComponent(search)}&limit=50`)).data.items,
  })
  const { register, handleSubmit, reset, formState: { errors } } = useForm<ParentFormValues>({
    resolver: zodResolver(parentSchema), defaultValues: { nama: '', phone: '', password: '', children: [] },
  })
  const children = user?.profiles.parent?.children
  const childRows = children ?? []
  useEffect(() => {
    if (!open) return
    reset({ nama: user ? `${user.first_name} ${user.last_name}`.trim() : '', phone: user?.phone ?? '', password: '', children: (children ?? []).map((child) => child.id_siswa) })
  }, [open, user, children, reset])
  const invalidate = () => { qc.invalidateQueries({ queryKey: ['users-overview'] }); onChanged() }
  const saveMut = useMutation({
    mutationFn: (values: ParentFormValues) => apiFetch('/users/parent/save', { method: 'POST', body: { ...values, id: user?.id ?? 0, children: values.children.map((id_siswa) => ({ id_siswa, hubungan: childRows.find((child) => child.id_siswa === id_siswa)?.hubungan ?? 'wali', is_primary: id_siswa === values.children[0] })) } }),
    onSuccess: (res) => { toast(res.message, 'success'); invalidate(); onClose() }, onError: (err: Error) => toast(err.message, 'error'),
  })
  const linkMut = useMutation({
    mutationFn: () => apiFetch('/users/parent/link', { method: 'POST', body: { user_id: user?.id, id_siswa: selectedChild, hubungan: relation, is_primary: false } }),
    onSuccess: (res) => { toast(res.message, 'success'); setSelectedChild(0); invalidate() }, onError: (err: Error) => toast(err.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title={user ? `Kelola Anak — ${user.nama}` : 'Tambah Akun Orang Tua'}>
    <form onSubmit={handleSubmit((values) => { if (!user && values.password.length < 6) { toast('Password minimal 6 karakter.', 'error'); return } saveMut.mutate(values) })} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
      <div className="grid gap-3 sm:grid-cols-2">
        <label className="space-y-1 text-xs font-semibold"><span>Nama Orang Tua</span><Input {...register('nama')} />{errors.nama && <p className="text-xs text-red-600">{errors.nama.message}</p>}</label>
        <label className="space-y-1 text-xs font-semibold"><span>Nomor HP / Username</span><Input {...register('phone')} disabled={Boolean(user)} />{errors.phone && <p className="text-xs text-red-600">{errors.phone.message}</p>}</label>
      </div>
      {!user && <label className="block space-y-1 text-xs font-semibold"><span>Password Awal</span><Input type="password" minLength={6} {...register('password')} /></label>}
      <div><div className="mb-1 text-xs font-semibold">Pilih siswa yang dihubungkan</div><Input placeholder="Cari nama atau NIS siswa..." value={search} onChange={(event) => setSearch(event.target.value)} /><div className="mt-2 max-h-40 space-y-1 overflow-y-auto rounded-lg border border-[var(--border)] p-2">{studentsQ.isLoading ? <p className="text-xs text-[var(--muted)]">Memuat siswa…</p> : studentsQ.data?.map((student) => <label key={student.id_siswa} className="flex items-center gap-2 text-xs"><input type="checkbox" value={student.id_siswa} {...register('children', { valueAsNumber: true })} /><span>{student.nama} — {student.nis} {student.nama_kelas ? `(${student.nama_kelas})` : ''}</span></label>)}</div></div>
      {user && <div className="rounded-lg border border-[var(--border)] p-2"><div className="mb-2 text-xs font-semibold">Relasi saat ini</div>{childRows.length === 0 ? <p className="text-xs text-[var(--muted)]">Belum ada anak terhubung.</p> : childRows.map((child) => <div key={child.id_siswa} className="flex items-center justify-between gap-2 py-1 text-xs"><span>{child.nama} ({child.nis}) — {child.hubungan}{child.is_primary ? ' • Utama' : ''}</span><Button type="button" size="sm" variant="danger" onClick={() => onRequestUnlink(user, child)}><Unlink size={12} /> Lepas</Button></div>)}</div>}
      {user && <div className="grid gap-2 sm:grid-cols-[1fr_120px_auto]"><select value={selectedChild} onChange={(event) => setSelectedChild(Number(event.target.value))} className={inputClass}><option value={0}>Pilih siswa untuk ditautkan</option>{studentsQ.data?.filter((student) => !childRows.some((child) => child.id_siswa === student.id_siswa)).map((student) => <option key={student.id_siswa} value={student.id_siswa}>{student.nama} ({student.nis})</option>)}</select><select value={relation} onChange={(event) => setRelation(event.target.value)} className={inputClass}><option value="ayah">Ayah</option><option value="ibu">Ibu</option><option value="wali">Wali</option></select><Button type="button" variant="outline" disabled={!selectedChild || linkMut.isPending} onClick={() => linkMut.mutate()}><Link2 size={13} /> Hubungkan</Button></div>}
      <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={onClose}>Tutup</Button><Button type="submit" disabled={saveMut.isPending}>{saveMut.isPending ? 'Menyimpan…' : 'Simpan Orang Tua'}</Button></div>
    </form>
  </Dialog>
}

const alumniSchema = z.object({
  nama_lengkap: z.string().trim().min(2, 'Nama minimal 2 karakter'),
  no_hp: z.string().min(9, 'Nomor HP minimal 9 digit'), tahun_lulus: z.string().min(4, 'Tahun lulus wajib diisi'),
  status_kegiatan: z.string(), instansi_kampus: z.string(), jabatan_jurusan: z.string(),
  kota_domisili: z.string(), negara_domisili: z.string(), link_linkedin: z.string(), bio_singkat: z.string(),
  id_siswa: z.number().int().nonnegative(), is_verified: z.boolean(), is_active: z.boolean(),
})
type AlumniFormValues = z.infer<typeof alumniSchema>

export function AlumniDialog({ open, onClose, onSaved, item }: { open: boolean; onClose: () => void; onSaved: () => void; item: AlumniRow | null }) {
  const { toast } = useToast(); const [search, setSearch] = useState('')
  const studentsQ = useQuery({ queryKey: ['user-student-options', search], enabled: open, queryFn: async () => (await apiFetch<{ items: StudentOption[] }>(`/users/student-options?search=${encodeURIComponent(search)}&limit=50`)).data.items })
  const { register, handleSubmit, reset, formState: { errors } } = useForm<AlumniFormValues>({ resolver: zodResolver(alumniSchema), defaultValues: {
    nama_lengkap: '', no_hp: '', tahun_lulus: '', status_kegiatan: 'kuliah', instansi_kampus: '', jabatan_jurusan: '',
    kota_domisili: '', negara_domisili: 'Indonesia', link_linkedin: '', bio_singkat: '', id_siswa: 0, is_verified: true, is_active: true,
  } })
  useEffect(() => {
    if (!open) return
    reset(item ? {
      nama_lengkap: item.nama_lengkap, no_hp: item.no_hp, tahun_lulus: item.tahun_lulus, status_kegiatan: item.status_kegiatan,
      instansi_kampus: item.instansi_kampus ?? '', jabatan_jurusan: item.jabatan_jurusan ?? '', kota_domisili: item.kota_domisili ?? '',
      negara_domisili: item.negara_domisili ?? 'Indonesia', link_linkedin: item.link_linkedin ?? '', bio_singkat: item.bio_singkat ?? '',
      id_siswa: item.id_siswa ?? 0, is_verified: Boolean(item.is_verified), is_active: Boolean(item.is_active),
    } : { nama_lengkap: '', no_hp: '', tahun_lulus: '', status_kegiatan: 'kuliah', instansi_kampus: '', jabatan_jurusan: '', kota_domisili: '', negara_domisili: 'Indonesia', link_linkedin: '', bio_singkat: '', id_siswa: 0, is_verified: true, is_active: true })
  }, [open, item, reset])
  const mut = useMutation({
    mutationFn: (values: AlumniFormValues) => apiFetch('/users/alumni/save', { method: 'POST', body: { ...values, id: item?.id ?? 0 } }),
    onSuccess: (res) => { toast(res.message, 'success'); onSaved(); onClose() }, onError: (err: Error) => toast(err.message, 'error'),
  })
  return <Dialog open={open} onClose={onClose} title={item ? 'Edit Profil Alumni' : 'Tambah Profil Alumni'}>
    <form onSubmit={handleSubmit((values) => mut.mutate(values))} className="max-h-[70vh] space-y-3 overflow-y-auto pr-1">
      <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Nama Lengkap</span><Input {...register('nama_lengkap')} />{errors.nama_lengkap && <p className="text-xs text-red-600">{errors.nama_lengkap.message}</p>}</label><label className="space-y-1 text-xs font-semibold"><span>Nomor HP</span><Input {...register('no_hp')} />{errors.no_hp && <p className="text-xs text-red-600">{errors.no_hp.message}</p>}</label><label className="space-y-1 text-xs font-semibold"><span>Tahun Lulus</span><Input {...register('tahun_lulus')} /></label><label className="space-y-1 text-xs font-semibold"><span>Status Kegiatan</span><select {...register('status_kegiatan')} className={inputClass}>{['kuliah', 'kerja', 'wirausaha', 'mencari_kerja', 'lainnya'].map((value) => <option key={value} value={value}>{value.replace('_', ' ')}</option>)}</select></label></div>
      <div className="grid gap-3 sm:grid-cols-2"><label className="space-y-1 text-xs font-semibold"><span>Instansi / Kampus</span><Input {...register('instansi_kampus')} /></label><label className="space-y-1 text-xs font-semibold"><span>Jabatan / Jurusan</span><Input {...register('jabatan_jurusan')} /></label><label className="space-y-1 text-xs font-semibold"><span>Kota Domisili</span><Input {...register('kota_domisili')} /></label><label className="space-y-1 text-xs font-semibold"><span>Negara</span><Input {...register('negara_domisili')} /></label></div>
      <label className="block space-y-1 text-xs font-semibold"><span>LinkedIn</span><Input type="url" {...register('link_linkedin')} /></label>
      <label className="block space-y-1 text-xs font-semibold"><span>Bio Singkat</span><Textarea rows={2} {...register('bio_singkat')} /></label>
      <label className="block space-y-1 text-xs font-semibold"><span>Tautkan ke Data Siswa</span><Input placeholder="Cari siswa..." value={search} onChange={(event) => setSearch(event.target.value)} /><select {...register('id_siswa', { valueAsNumber: true })} className={inputClass}><option value={0}>Tidak ditautkan</option>{item?.id_siswa && !studentsQ.data?.some((student) => student.id_siswa === item.id_siswa) && <option value={item.id_siswa}>{item.nama_siswa || 'Siswa terkait'} ({item.nis || item.id_siswa})</option>}{studentsQ.data?.map((student) => <option key={student.id_siswa} value={student.id_siswa}>{student.nama} ({student.nis})</option>)}</select></label>
      <div className="flex gap-4 text-xs font-semibold"><label className="flex items-center gap-2"><input type="checkbox" {...register('is_verified')} /> Verified</label><label className="flex items-center gap-2"><input type="checkbox" {...register('is_active')} /> Aktif</label></div>
      <div className="flex justify-end gap-2 border-t border-[var(--border)] pt-3"><Button type="button" variant="outline" onClick={onClose}>Batal</Button><Button type="submit" disabled={mut.isPending}>{mut.isPending ? 'Menyimpan…' : 'Simpan Alumni'}</Button></div>
    </form>
  </Dialog>
}

export function GenerateResultDialog({ result, onClose }: { result: GenerateResult | null; onClose: () => void }) {
  return <Dialog open={Boolean(result)} onClose={onClose} title="Hasil Generate Akun">
    <div className="max-h-[65vh] space-y-3 overflow-y-auto pr-1">
      <p className="text-xs text-[var(--muted)]">Password sementara hanya ditampilkan di sini. Simpan dan distribusikan secara aman, lalu minta pengguna menggantinya.</p>
      {result?.accounts.length ? result.accounts.map((account) => <div key={account.user_id} className="rounded-lg border border-[var(--border)] p-3 text-xs"><div className="font-bold">{account.nama} — @{account.username}</div><div className="mt-1 flex items-center gap-1 font-mono"><KeyRound size={12} /> {account.temporary_password}</div></div>) : <EmptyState title="Tidak ada akun baru" description={result ? `${result.summary.skipped} dilewati, ${result.summary.failed} gagal.` : ''} />}
      {result && result.failed.length > 0 && <div className="text-xs text-red-600">{result.failed.map((item) => `ID ${item.id}: ${item.reason}`).join('\n')}</div>}
      <div className="flex justify-end"><Button onClick={onClose}>Tutup</Button></div>
    </div>
  </Dialog>
}
